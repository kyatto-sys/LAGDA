{{--
    EMAIL (HTML): CREDENTIALS — ipinapadala sa BAGONG estudyante ang kanilang SR code at initial password pagkatapos ma-approve.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA Account Credentials</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f5f5f5; padding: 40px;">
    <div style="max-width: 500px; margin: auto; background: white; border-radius: 12px; padding: 32px; box-shadow: 0 2px 12px rgba(0,0,0,0.1);">
        <h2 style="color: #8B0000; margin-top: 0;">Welcome to LAGDA!</h2>
        <p>Hello <strong>{{ $srCode }}</strong>,</p>
        <p>Your vehicle registration has been approved. You can now log in to your account using the credentials below:</p>

        <div style="background: #f9f9f9; border-radius: 8px; padding: 16px; margin: 20px 0;">
            <p style="margin: 6px 0;"><strong>Username (SR-Code):</strong> {{ $srCode }}</p>
            <p style="margin: 6px 0;"><strong>Password:</strong> {{ $password }}</p>
        </div>

        <p><a href="{{ route('login') }}" style="display: inline-block; background: #8B0000; color: white; padding: 10px 24px; border-radius: 50px; text-decoration: none; font-weight: bold;">Log In Now</a></p>

        <p style="color: #888; font-size: 12px; margin-top: 24px;">Please change your password after your first login for security purposes.</p>
    </div>
</body>
</html>