{{--
    EMAIL (HTML): Vehicle added — ipinapadala kapag may bagong sasakyan na naidagdag sa account ng estudyante (kasama ang sticker number).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Vehicle Added</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f5f5f5; padding: 40px;">
    <div style="max-width: 500px; margin: auto; background: white; border-radius: 12px; padding: 32px; box-shadow: 0 2px 12px rgba(0,0,0,0.1);">
        <h2 style="color: #8B0000; margin-top: 0;">New Vehicle Registered</h2>
        <p>Hello <strong>{{ $studentName }}</strong>,</p>
        <p>A new vehicle has been added to your LAGDA account. You now have <strong>{{ $vehicleCount }}</strong> registered vehicle(s).</p>

        <div style="background: #f9f9f9; border-radius: 8px; padding: 16px; margin: 20px 0;">
            <p style="margin: 6px 0;"><strong>Plate Number:</strong> {{ $plateNumber }}</p>
            <p style="margin: 6px 0;"><strong>Sticker Number:</strong> {{ $stickerNumber }}</p>
        </div>

        <p>You can continue using your existing login credentials (SR-Code / Email and password) to access your account and manage all your vehicles.</p>

        <p><a href="{{ route('login') }}" style="display: inline-block; background: #8B0000; color: white; padding: 10px 24px; border-radius: 50px; text-decoration: none; font-weight: bold;">Log In Now</a></p>
    </div>
</body>
</html>