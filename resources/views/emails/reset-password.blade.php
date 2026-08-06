{{--
    EMAIL (HTML): Forgot password — ang CUSTOM na template natin ng reset link (may SR code at pangalan ng estudyante).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Your LAGDA Password</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f5f5f5; padding: 40px;">
    <div style="max-width: 500px; margin: auto; background: white; border-radius: 12px; padding: 32px; box-shadow: 0 2px 12px rgba(0,0,0,0.1);">
        <h2 style="color: #8B0000; margin-top: 0;">Reset Your Password</h2>
        <p>Hello <strong>{{ $name }}</strong>,</p>
        <p>You are receiving this email because we received a password reset request for your LAGDA account (SR-Code: <strong>{{ $srCode }}</strong>).</p>

        <p style="text-align: center; margin: 28px 0;">
            <a href="{{ $url }}" style="display: inline-block; background: #8B0000; color: white; padding: 12px 32px; border-radius: 50px; text-decoration: none; font-weight: bold; font-size: 15px;">Reset Password</a>
        </p>

        <p style="color: #888; font-size: 12px;">This password reset link will expire in 60 minutes.</p>
        <p style="color: #888; font-size: 12px;">If you did not request a password reset, no further action is required.</p>
    </div>
</body>
</html>
