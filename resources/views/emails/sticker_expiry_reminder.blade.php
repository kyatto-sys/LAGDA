{{--
    EMAIL (HTML): Sticker expiry reminder — the daily countdown sent to a
    student whose sticker is inside the 15-day window, down to the last
    day. Renewing is the only thing that stops it, so the mail says that
    plainly instead of offering an unsubscribe nobody needs to press.

    TABLE SHELL, INLINE STYLES: email clients (Gmail above all) drop <div>
    layout and most of what a <style> block declares, so the card is laid
    out with presentation tables and every style rides on the element it
    belongs to. The header is the SITE's header transplanted — gray band,
    3px maroon underline, circular logo, name, tag, system line — and the
    type is Arial throughout, the font every LAGDA page runs on, so the
    mail reads as this system's, not as a template.

    The renewal button points at the renewal form (/vehiclerenewal). A
    student must sign in first — the form reads their account's own
    vehicles — so the tap goes: sign in once, then straight to the form.
    (The route used to be reachable by guests, which fataled on a null
    user; it now sits behind auth and returns the reader here after
    login.)
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sticker Expiry Reminder</title>
</head>
<body style="margin: 0; padding: 0; background: #efece8; font-family: Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background: #efece8; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="520" cellpadding="0" cellspacing="0"
                       style="max-width: 520px; width: 100%; background: #ffffff; border: 1px solid #e6e3dd; border-radius: 14px; overflow: hidden; font-family: Arial, sans-serif;">

                    {{-- Header: the site's own header, transplanted — the
                         same gray band, the same 3px maroon underline, the
                         same circular logo, name, tag, and system line a
                         student sees on every LAGDA page (and Arial, the
                         font the whole site runs on). --}}
                    <tr>
                        <td style="background: #f5f5f5; border-bottom: 3px solid #8B0000; padding: 12px 22px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" style="font-family: Arial, sans-serif;">
                                <tr>
                                    <td style="vertical-align: middle; padding-right: 12px;">
                                        <img src="{{ asset('images/logo.png') }}" width="46" height="46" alt="BatStateU"
                                             style="border-radius: 50%; display: block; border: 0; background: #fff;">
                                    </td>
                                    <td style="vertical-align: middle;">
                                        <div style="font-size: 16px; color: #2b2b2b; font-weight: bold; margin: 0; line-height: 1.2;">
                                            Batangas State University - JPLPC Malvar
                                        </div>
                                        <div style="font-size: 10px; color: #8B0000; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; margin: 2px 0 0;">
                                            The National Engineering University
                                        </div>
                                        <div style="font-size: 11px; color: #666; margin: 3px 0 0;">
                                            Logging Automation for Gate-entry Data Acquisition System
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding: 26px 28px 0;">
                            {{-- The countdown, as a chip: the one fact the rest of the mail hangs on. --}}
                            <p style="margin: 0 0 14px;">
                                <span style="display: inline-block; background: {{ $lastDay ? '#b45309' : '#8B0000' }}; color: #ffffff; padding: 6px 16px; border-radius: 50px; font-size: 11.5px; font-weight: bold; letter-spacing: 1.2px;">
                                    {{ $lastDay ? 'LAST DAY' : strtoupper($daysLeft . ' ' . \Illuminate\Support\Str::plural('DAY', $daysLeft) . ' LEFT') }}
                                </span>
                            </p>

                            <h2 style="color: #8B0000; font-size: 22px; margin: 0 0 12px;">
                                {{ $lastDay ? 'Your sticker expires tomorrow' : 'Your sticker expires in ' . $daysLeft . ' ' . \Illuminate\Support\Str::plural('day', $daysLeft) }}
                            </h2>

                            <p style="color: #333; font-size: 14px; margin: 0 0 8px;">
                                Hello <strong>{{ $studentName }}</strong>,
                            </p>

                            {{-- The date is bolded IN the markup, not with tags
                                 inside a {{ }} string — Blade escapes those,
                                 and the reader sees the brackets themselves. --}}
                            <p style="color: #444; font-size: 14px; line-height: 1.6; margin: 0 0 4px;">
                                @if ($lastDay)
                                    Tomorrow, {{ $expiresOn }}, is the last day of validity for your vehicle sticker. Renew today so your QR code keeps working at the gate.
                                @else
                                    Your vehicle sticker expires on <strong style="color: #8B0000;">{{ $expiresOn }}</strong> ({{ $expiresDay }}) — {{ $daysLeft }} {{ \Illuminate\Support\Str::plural('day', $daysLeft) }} from today.
                                @endif
                            </p>
                        </td>
                    </tr>

                    {{-- The vehicles, as one ruled card with the theme's left accent. --}}
                    <tr>
                        <td style="padding: 14px 28px 0;">
                            <div style="background: #f7f6f4; border: 1px solid #e6e3dd; border-left: 4px solid #8B0000; border-radius: 8px; padding: 12px 18px;">
                                @foreach ($vehicles as $vehicle)
                                    <div style="{{ $loop->last ? '' : 'border-bottom: 1px solid #e6e3dd; padding-bottom: 12px; margin-bottom: 12px;' }}">
                                        <p style="margin: 5px 0; font-size: 13.5px; color: #333;"><strong>Sticker Number:</strong> {{ $vehicle['sticker'] }}</p>
                                        <p style="margin: 5px 0; font-size: 13.5px; color: #333;"><strong>Plate Number:</strong> {{ $vehicle['plate'] }}</p>
                                        <p style="margin: 5px 0; font-size: 13.5px; color: #333;"><strong>Vehicle:</strong> {{ $vehicle['label'] }}</p>
                                        <p style="margin: 5px 0; font-size: 13.5px; color: #333;"><strong>Expires on:</strong> {{ $vehicle['expires'] }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 16px 28px 0;">
                            <p style="color: #555; font-size: 13px; line-height: 1.6; margin: 0 0 20px;">
                                An expired sticker is turned away at the scan, so it is worth renewing
                                before {{ $lastDay ? 'tomorrow' : $expiresOn }} rather than after.
                                Renewing is also what ends these reminders — nothing else needs to be
                                done to stop them.
                            </p>

                            <p style="margin: 0 0 8px;">
                                <a href="{{ route('vehicle.renewal') }}"
                                   style="display: inline-block; background: #8B0000; color: #ffffff; padding: 13px 30px; border-radius: 8px; text-decoration: none; font-size: 15px; font-weight: bold; letter-spacing: 0.3px;">
                                    Renew My Sticker
                                </a>
                            </p>

                            {{-- Sign-in is the gate in front of the form —
                                 say it plainly, so a tap from a signed-out
                                 phone reads as a step, not as a dead end. --}}
                            <p style="font-size: 12.5px; color: #666; margin: 12px 0 0;">
                                <strong>Note:</strong> You must be signed in to your student account
                                (SR-Code / Email and password) to renew — the renewal form opens
                                right after you sign in.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 22px 28px 26px;">
                            <p style="font-size: 12px; color: #777; line-height: 1.6; border-top: 1px solid #eee; padding-top: 16px; margin: 0;">
                                Student: {{ $studentName }} ({{ $srCode }}). This reminder is sent once
                                a day while your sticker is within 15 days of expiry — renewing is the
                                only thing that stops it.
                            </p>
                            <p style="font-size: 11px; color: #999; margin: 8px 0 0;">
                                Automated message from LAGDA · Questions? Reply to lagda.tneu2026@gmail.com
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
