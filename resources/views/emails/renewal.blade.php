{{--
    EMAIL (HTML): Vehicle renewed — sent when the admin approves a renewal,
    carrying the new validity date. Same card design as the other LAGDA
    approval mails.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Renewed</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f5f5f5; padding: 40px;">
    <div style="max-width: 500px; margin: auto; background: white; border-radius: 12px; padding: 32px; box-shadow: 0 2px 12px rgba(0,0,0,0.1);">
        <h2 style="color: #8B0000; margin-top: 0;">Vehicle Renewed</h2>
        <p>Hello <strong>{{ $studentName }}</strong>,</p>
        <p>Your vehicle renewal has been <strong>approved</strong>. The sticker is now valid until <strong>{{ $validUntil }}</strong>.</p>

        <div style="background: #f9f9f9; border-radius: 8px; padding: 16px; margin: 20px 0;">
            <p style="margin: 6px 0;"><strong>SR Code:</strong> {{ $srCode }}</p>
            <p style="margin: 6px 0;"><strong>Plate Number:</strong> {{ $plateNumber }}</p>
            <p style="margin: 6px 0;"><strong>Sticker Number:</strong> {{ $stickerNumber }}</p>
            <p style="margin: 6px 0;"><strong>Valid Until:</strong> {{ $validUntil }}</p>
        </div>

        <p>Continue using your existing login credentials (SR-Code / Email and password) — the renewal changed nothing about them.</p>

        <p><a href="{{ route('login') }}" style="display: inline-block; background: #8B0000; color: white; padding: 10px 24px; border-radius: 50px; text-decoration: none; font-weight: bold;">Log In Now</a></p>
    </div>
</body>
</html>
