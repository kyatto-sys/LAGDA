<?php

namespace App\Services;

use App\Mail\AdminRequestMail;
use App\Mail\StudentRequestReceivedMail;
use App\Models\Admin;
use App\Models\RegistrationRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

// Sends the heads-up a filing creates: the ADMIN hears that there is
// something to verify, and the STUDENT receives a receipt that their
// own submission landed.
//
// Two things this has to survive:
//
//  1. A MAIL THAT CANNOT BE SENT MUST NEVER FAIL THE STUDENT'S
//     SUBMISSION. The student is already waiting on their form; a
//     notification is a courtesy, not a gate.
//
//  2. ONE BAD ADDRESS MUST NOT KILL THE MAIL. The admin accounts carry
//     whatever address they signed up with, and an address whose domain
//     has no mail server at all makes the whole SMTP transaction fail —
//     including the recipients that are perfectly deliverable. So every
//     address gets its own mail.
//
// It no longer sends in line: the mail itself (AdminRequestMail) is
// queued on the database connection and a cron job on the server runs
// `queue:work --stop-when-empty` every minute to flush it — the student's
// own submission no longer waits on a single admin's SMTP session.
class AdminRequestNotifier
{
    public static function notify(RegistrationRequest $req): void
    {
        $recipients = static::recipients();

        if ($recipients->isEmpty()) {
            return;
        }

        $details = static::details($req);

        foreach ($recipients as $address) {
            try {
                Mail::to($address)->send(new AdminRequestMail(...$details));
            } catch (\Throwable $e) {
                Log::warning('Admin request notification to ' . $address . ' failed: ' . $e->getMessage());
            }
        }

        static::receipt($req);
    }

    /**
     * The student's own receipt. Where it goes: the account's email when
     * they filed while signed in, otherwise the G-Suite address the fresh
     * registration carried in its form. No address, no receipt — and a
     * lost receipt must never touch the submission.
     */
    protected static function receipt(RegistrationRequest $req): void
    {
        $address = ($req->user->email ?? ($req->form_data['gsuite_account'] ?? '')) ?: null;

        if (! $address) {
            return;
        }

        $details = static::details($req);

        try {
            Mail::to($address)->send(new StudentRequestReceivedMail(
                $details['requestType'],
                $details['studentName'],
                $details['srCode'],
                $details['submittedAt']
            ));
        } catch (\Throwable $e) {
            Log::warning('Student request receipt to ' . $address . ' failed: ' . $e->getMessage());
        }
    }

    /**
     * Where the notification goes: the configured inbox and the verify-document
     * inbox.  Admin accounts are deliberately excluded from the notification
     * list so that a stored `admin@lagda.edu` address does not receive
     * duplicate copies.  The admin can still log in via the admin@lagda.edu
     * account; it just won't be mailed notifications.
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    public static function recipients()
    {
        $configured = array_filter(array_map('trim', explode(',', (string) config('mail.admin_notification_address'))));
        $verifyInbox = trim((string) config('mail.verify_document_notification_address'));

        return collect([$verifyInbox, ...$configured])->unique()->values();
    }

    /**
     * What the admin needs to judge the request without opening it.
     *
     * @return array<string, mixed>
     */
    protected static function details(RegistrationRequest $req): array
    {
        $data = $req->form_data ?? [];

        $name = trim(implode(' ', array_filter([
            $data['first_name'] ?? '',
            $data['middle_name'] ?? '',
            $data['last_name'] ?? '',
        ]))) ?: ($req->user->name ?? '—');

        $srCode = $data['sr_code'] ?? ($req->user->sr_code ?? '—');

        $plate = $data['plate_number'] ?? null;
        if ($plate === null || $plate === '' || $plate === 'N/A') {
            $plate = 'N/A';
        }

        return [
            'requestType'   => static::label($req->type),
            'studentName'   => $name,
            'srCode'        => $srCode,
            'vehicleType'   => $data['vehicle_type'] ?? '—',
            'plateNumber'   => $plate,
            'documentCount' => count($req->documents ?? []),
            'submittedAt'   => optional($req->created_at)->format('F d, Y, g:i A') ?? '—',
            'reviewUrl'     => route('admin.verify_detail', $req->id),
        ];
    }

    protected static function label(string $type): string
    {
        return match ($type) {
            'renewal'            => 'Renewal',
            'additional_vehicle' => 'Additional Vehicle',
            default              => 'Registration',
        };
    }
}
