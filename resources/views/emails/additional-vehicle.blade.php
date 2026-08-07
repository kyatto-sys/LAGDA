{{--
    EMAIL (HTML): Additional vehicle approved/rejected — sent to the student when the second vehicle application has been processed.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Additional Vehicle Application {{ ucfirst($action) }}</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f5f5f5; padding: 40px;">
    <div style="max-width: 500px; margin: auto; background: white; border-radius: 12px; padding: 32px; box-shadow: 0 2px 12px rgba(0,0,0,0.1);">
        <h2 style="color: #8B0000; margin-top: 0;">Additional Vehicle {{ ucfirst($action) }}</h2>
        <p>Hello <strong>{{ $studentName }}</strong>,</p>
        @if($action === 'approved')
        <p>Your application for an additional vehicle has been <strong style="color: #28a745;">approved</strong>.</p>
        @else
        <p>Your application for an additional vehicle has been <strong style="color: #dc3545;">rejected</strong>.</p>
        @endif

        <div style="background: #f9f9f9; border-radius: 8px; padding: 16px; margin: 20px 0;">
            <p style="margin: 6px 0;"><strong>Plate Number:</strong> {{ $plateNumber }}</p>
            @if($action === 'approved')
            <p style="margin: 6px 0;"><strong>Sticker Number:</strong> {{ $stickerNumber }}</p>
            @endif
        </div>

        @if($action === 'approved')
        <p>You can now use this vehicle for entry. Your existing login credentials remain the same.</p>
        <p><a href="{{ route('login') }}" style="display: inline-block; background: #8B0000; color: white; padding: 10px 24px; border-radius: 50px; text-decoration: none; font-weight: bold;">Go to Dashboard</a></p>
        @else
        <p>If you have any questions, please contact the administration office.</p>
        @endif

        <p style="color: #888; font-size: 12px; margin-top: 24px;">This is an automated message from LAGDA — Batangas State University.</p>
    </div>
</body>
</html>
