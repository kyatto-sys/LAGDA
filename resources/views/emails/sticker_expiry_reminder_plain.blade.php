{{--
    EMAIL (Plain text): The plain-text version of the sticker expiry reminder.
--}}
Hello {{ $studentName }},

{{ $lastDay ? 'Your sticker expires tomorrow.' : 'Your sticker expires in ' . $daysLeft . ' ' . \Illuminate\Support\Str::plural('day', $daysLeft) . '.' }}

{{ $lastDay
    ? 'Tomorrow, ' . $expiresOn . ', is the last day of validity for your vehicle sticker. Renew today so your QR code keeps working at the gate.'
    : 'Your vehicle sticker expires on ' . $expiresOn . ' (' . $expiresDay . ') — ' . $daysLeft . ' ' . \Illuminate\Support\Str::plural('day', $daysLeft) . ' from today.' }}

Your vehicles:
@foreach ($vehicles as $vehicle)
- Sticker Number: {{ $vehicle['sticker'] }}
  Plate Number:   {{ $vehicle['plate'] }}
  Vehicle:        {{ $vehicle['label'] }}
  Expires on:     {{ $vehicle['expires'] }}
@endforeach

An expired sticker is turned away at the scan, so it is worth renewing before {{ $lastDay ? 'tomorrow' : $expiresOn }} rather than after.
Renewing is also what ends these reminders — nothing else needs to be done to stop them.

Renew your sticker here: {{ route('vehicle.renewal') }}
Note: you must be signed in to your student account (SR-Code / Email and password) to renew — the renewal form opens right after you sign in.

Student: {{ $studentName }} ({{ $srCode }}). This reminder is sent once a day while your sticker is within 15 days of expiry — SR-Code / Email and your password are how you sign in to renew.

This is an automated message from LAGDA — Batangas State University. Do not reply to this email.