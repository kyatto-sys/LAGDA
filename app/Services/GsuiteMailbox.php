<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

// G-SUITE MAILBOX CHECKER
//
// An account is only worth creating if the student's G-Suite inbox is
// real: the credentials email, the reminders and every other notice go
// there. If the mailbox does not exist, the mail silently dies and the
// student can never receive anything — so the approval refuses to bring
// such an account to life.
//
// How "does this mailbox exist?" is answered without sending anything:
// the SMTP servers of the mail domain are asked — MAIL FROM a real
// address, RCPT TO the one being checked. A mailbox the server knows
// answers with 2xx; a mailbox it knows is missing answers with a 5xx
// that names the recipient as unknown. Nothing is delivered either way;
// the probe is the SAME question any mail server answers before it even
// accepts a message.
//
// Some web hosts forbid their servers from even ASKING that question —
// outbound SMTP (port 25) is barred on shared plans like Hostinger's,
// which is exactly the situation this project runs into: the probe
// times out and no verdict ever arrives. So when a ZeroBounce key is
// configured, the question goes to them instead: they perform the same
// RCPT answer on their own network and report the verdict over plain
// HTTPS. A free account carries the few new registrations a month.
//
// Failing to answer is not a verdict. A network hiccup, a 4xx or any
// 5xx that is NOT clearly "user unknown" leaves the answer UNKNOWN and
// the approval proceeds — a flaky network must never block a student.
// Only a literal "this mailbox does not exist" is acted on.
//
// Only the university's G-Suite domain is ever probed; every other
// address (the placeholder fallback, personal Gmail, whatever) returns
// UNKNOWN without touching the network, so private inboxes are never
// guessed at and nothing new is blocked by mistake.
class GsuiteMailbox
{
    /** The only domain whose inboxes are checked. */
    private const GSUITE_SUFFIX = '@g.batstate-u.edu.ph';

    /** Google's primary mail exchanger — asked when DNS lists nothing. */
    private const FALLBACK_MX = 'aspmx.l.google.com';

    /** MAIL FROM the system actually sends from (also heard by mailers). */
    private const SENDER = 'lagda.tneu2026@gmail.com';

    /** How long each verdict is remembered. */
    private const CACHE_TRUE_MINUTES  = 60 * 24;  // exists — a full day
    private const CACHE_FALSE_MINUTES = 120;      // missing — recheck soon, students do create accounts late
    private const CACHE_UNKNOWN_MINUTES = 5;      // no answer — rest the network briefly

    /**
     * Test-only verdict overrides. Set via fake() — never probed in tests.
     * @var array<string, bool>|null
     */
    private static ?array $fake = null;

    /** Tests set verdicts here instead of opening SMTP sockets. */
    public static function fake(?array $map): void
    {
        self::$fake = $map;
    }

    /**
     * TRUE = the mailbox exists.
     * FALSE = the mail server swears the mailbox does not exist.
     * NULL = cannot say (not a G-Suite address, network trouble, or a
     *        response that is not clearly one of the two above).
     */
    public static function exists(?string $email): ?bool
    {
        $email = strtolower(trim((string) $email));

        if ($email === '' || !str_ends_with($email, self::GSUITE_SUFFIX)) {
            return null;
        }

        if (self::$fake !== null) {
            return self::$fake[$email] ?? null;
        }

        $key = 'gsuite_mailbox_' . md5($email);
        $cached = Cache::get($key);
        if ($cached !== null) {
            return $cached === 'unknown' ? null : (bool) $cached;
        }

        // With a ZeroBounce key the verdict comes from them (their network
        // can ask the same RCPT question even where our host cannot);
        // without one, the mail servers are asked directly. Tests never
        // open SMTP sockets — a keyless testing run counts as UNKNOWN,
        // while key-backed tests exercise the ZeroBounce reader through
        // the faked HTTP layer.
        if (config('services.zerobounce.key')) {
            $verdict = self::viaZeroBounce($email);
        } elseif (app()->environment('testing')) {
            $verdict = null;
        } else {
            $verdict = self::probe($email);
        }

        if ($verdict === true) {
            Cache::put($key, true, now()->addMinutes(self::CACHE_TRUE_MINUTES));
        } elseif ($verdict === false) {
            Cache::put($key, false, now()->addMinutes(self::CACHE_FALSE_MINUTES));
        } else {
            Cache::put($key, 'unknown', now()->addMinutes(self::CACHE_UNKNOWN_MINUTES));
        }

        return $verdict;
    }

    /**
     * The ZeroBounce answer: their server does the mailbox check and
     * replies with a status word. Read as verdicts the same way the SMTP
     * replies are: "valid" means the mailbox exists; "invalid" means it
     * does NOT — but only when their sub-status says the MAILBOX itself
     * is at fault (not the domain, a suppression list or their own
     * uncertainty, which all stay UNKNOWN). Anything unreadable is
     * UNKNOWN — a checker outage must never block a student.
     */
    private static function viaZeroBounce(string $email): ?bool
    {
        try {
            $resp = \Illuminate\Support\Facades\Http::timeout(20)
                ->get('https://api.zerobounce.net/v2/validate', [
                    'api_key' => config('services.zerobounce.key'),
                    'email'   => $email,
                ]);
        } catch (\Throwable) {
            return null; // unreachable — no verdict, approval proceeds
        }

        if (!$resp->successful()) {
            return null;
        }

        $status = strtolower((string) $resp->json('status'));
        $sub    = strtolower((string) $resp->json('sub_status'));

        if ($status === 'valid') {
            return true;
        }

        if ($status === 'invalid') {
            // The mailbox genuinely does not exist / cannot receive mail.
            if (in_array($sub, ['mailbox_not_found', 'bad_mailbox', 'email_disabled'], true)) {
                return false;
            }
            return null; // invalid for some other reason — stay UNKNOWN
        }

        return null;
    }

    /**
     * The SMTP question: RCPT TO this address and hear what the mail
     * exchangers say. Walks the domain's MX list, stopping at the first
     * that answers; no MX reachable at all ends UNKNOWN.
     */
    private static function probe(string $email): ?bool
    {
        $domain = substr($email, strpos($email, '@') + 1);

        $hosts = [];
        if (function_exists('getmxrr')) {
            getmxrr($domain, $hosts);
        }
        if (!$hosts) {
            $hosts = [self::FALLBACK_MX];
        }

        foreach ($hosts as $host) {
            $sock = @fsockopen($host, 25, $errno, $errstr, 5);
            if (!$sock) {
                continue; // this exchanger unreachable — try the next one
            }

            try {
                // SMTP answers may wrap over several "250-" lines and end
                // with one "250 " line; say() reads up to that full line.
                if (!self::say($sock, null, '220')) continue;

                if (self::say($sock, 'EHLO ' . (parse_url(config('app.url'), PHP_URL_HOST) ?: 'bsumalvar-lagda.com'), '250')) {
                    // happy path
                } elseif (!self::say($sock, 'HELO ' . (parse_url(config('app.url'), PHP_URL_HOST) ?: 'bsumalvar-lagda.com'), '250')) {
                    continue;
                }

                if (!self::say($sock, "MAIL FROM:<" . self::SENDER . ">", '250')) continue;

                $resp = self::say($sock, "RCPT TO:<{$email}>", null);
                self::say($sock, 'QUIT', null);

                if ($resp === null) continue;

                $code = (int) substr($resp, 0, 3);
                $desc = strtolower($resp);

                if ($code >= 200 && $code < 300) {
                    return true; // the exchanger KNOWS this mailbox
                }

                // A 5xx is only "does not exist" when the server says so in
                // words ("550 5.1.1 The email account ... does not exist").
                // Relaying complaints, spam refusals and everything else
                // that is not literally a missing recipient stay UNKNOWN.
                if ($code >= 500) {
                    if (str_contains($desc, '5.1.1')
                        || str_contains($desc, 'does not exist')
                        || str_contains($desc, 'doesn\'t exist')
                        || str_contains($desc, 'unknown user')
                        || str_contains($desc, 'user unknown')
                        || str_contains($desc, 'recipient rejected')
                        || str_contains($desc, 'no such user')
                        || str_contains($desc, 'no such recipient')) {
                        return false;
                    }
                }

                return null; // grey-listed, rate-limited, refusing relay...
            } finally {
                fclose($sock);
            }
        }

        return null; // no exchanger answered at all
    }

    /**
     * One step of the SMTP conversation: write the command (or only
     * listen, when $command is null, for the very first greeting), read
     * until the final status line (single-line "250 xxx" ends it; the
     * multiline "250-xxx" continuations do not), and — when $expect is
     * given — insist the conversation meaning is that code.
     *
     * Returns the full final line's text, or null when the connection
     * failed to answer in step (the caller then knows this exchanger
     * cannot be trusted to answer and tries the next).
     */
    private static function say($sock, ?string $command, ?string $expect): ?string
    {
        stream_set_timeout($sock, 8);

        if ($command !== null) {
            fwrite($sock, $command . "\r\n");
        }

        $final = '';

        while (($line = fgets($sock, 256)) !== false) {
            $final = trim($line);

            // "250-" hangs the reply open; "250 " closes it.
            if (preg_match('/^\d{3} /', $final)) {
                break;
            }
        }

        if ($final === '') {
            return null; // the socket went silent
        }
        if ($expect !== null && !str_starts_with($final, $expect)) {
            return null; // not the reply step this command needs
        }
        return $final;
    }
}
