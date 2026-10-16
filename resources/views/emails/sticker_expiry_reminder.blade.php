{{--
    EMAIL (HTML): Sticker expiry reminder — the daily countdown sent to a
    student whose sticker is inside the 15-day window, down to the last
    day. Renewing is the only thing that stops it, so the mail says that
    plainly instead of offering a link nobody needs to press.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sticker Expiry Reminder</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f5f5f5; padding: 40px;">
    <div style="max-width: 500px; margin: auto; background: white; border-radius: 12px; padding: 32px; box-shadow: 0 2px 12px rgba(0,0,0,0.1);">

        {{-- The countdown, as a chip: the one fact the rest of the mail hangs on. --}}
        <p style="margin: 0 0 14px;">
            <span style="display: inline-block; background: {{ $lastDay ? '#b45309' : '#8B0000' }}; color: #fff; padding: 6px 16px; border-radius: 50px; font-size: 12px; font-weight: bold; letter-spacing: 1px;">
                {{ $lastDay ? 'TOMORROW' : strtoupper($daysLeft . ' ' . \Illuminate\Support\Str::plural('DAY', $daysLeft) . ' LEFT') }}
            </span>
        </p>

        <h2 style="color: #8B0000; margin-top: 0;">
            {{ $lastDay ? 'Your sticker expires tomorrow' : 'Your sticker expires in ' . $daysLeft . ' ' . \Illuminate\Support\Str::plural('day', $daysLeft) }}
        </h2>

        <p>Hello <strong>{{ $studentName }}</strong>,</p>

        <p>
            {{ $lastDay
                ? 'Tomorrow, ' . $expiresOn . ', is the last day of validity for your vehicle sticker. Renew today so your QR code keeps working at the gate.'
                : 'Your vehicle sticker expires on <strong>' . $expiresOn . '</strong> (' . $expiresDay . ') — ' . $daysLeft . ' ' . \Illuminate\Support\Str::plural('day', $daysLeft) . ' from today.' }}
        </p>

        <div style="background: #f9f9f9; border-radius: 8px; padding: 16px; margin: 20px 0;">
            @foreach ($vehicles as $vehicle)
                <div style="{{ $loop->last ? '' : 'border-bottom: 1px solid #e6e6e6; padding-bottom: 12px; margin-bottom: 12px;' }}">
                    <p style="margin: 6px 0;"><strong>Sticker Number:</strong> {{ $vehicle['sticker'] }}</p>
                    <p style="margin: 6px 0;"><strong>Plate Number:</strong> {{ $vehicle['plate'] }}</p>
                    <p style="margin: 6px 0;"><strong>Vehicle:</strong> {{ $vehicle['label'] }}</p>
                    <p style="margin: 6px 0;"><strong>Expires on:</strong> {{ $vehicle['expires'] }}</p>
                </div>
            @endforeach
        </div>

        <p>
            An expired sticker is turned away at the scan, so it is worth renewing
            before {{ $lastDay ? 'tomorrow' : $expiresOn }} rather than after.
            Renewing is also what ends these reminders — nothing else needs to be
            done to stop them.
        </p>

        <p>
            <a href="{{ route('renewal.create') }}"
               style="display: inline-block; background: #8B0000; color: white; padding: 10px 24px; border-radius: 50px; text-decoration: none; font-weight: bold;">
                Renew My Sticker
            </a>
        </p>

        <p style="font-size: 12px; color: #777; margin-top: 26px;">
            Student: {{ $studentName }} ({{ $srCode }}). This reminder is sent once
            a day while your sticker is within 15 days of expiry — SR-Code / Email
            and your password are how you sign in to renew.
        </p>
    </div>
</body>
</html>
