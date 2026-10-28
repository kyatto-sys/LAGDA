{{--
    EMAIL (HTML): The student's receipt — their filing was received.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>We received your {{ $requestType }} request</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f5f5f5; padding: 40px;">
    <div style="max-width: 560px; margin: auto; background: white; border-radius: 12px; padding: 32px; box-shadow: 0 2px 12px rgba(0,0,0,0.1);">
        <h2 style="color: #8B0000; margin-top: 0;">We received your {{ $requestType }} request</h2>
        <p>Hi {{ $studentName }}, your <strong>{{ $requestType }}</strong> application reached the LAGDA panel safely. Here is your receipt:</p>

        <div style="background: #f9f9f9; border-radius: 8px; padding: 16px; margin: 20px 0;">
            <p style="margin: 6px 0;"><strong>SR Code:</strong> {{ $srCode }}</p>
            <p style="margin: 6px 0;"><strong>Submitted:</strong> {{ $submittedAt }}</p>
        </div>

        <p><strong>What happens next?</strong></p>
        <p style="margin: 6px 0;">1. The admin reviews your documents in the Verify Documents page.</p>
        <p style="margin: 6px 0;">2. If everything checks out, you receive the approval mail — with your login credentials alongside it — in this same inbox.</p>
        @if ($requestType === 'Registration')
            {{-- A fresh registration has no account yet: the My Vehicle
                 page unlocks only after the admin approves and the
                 credentials arrive. Pointing at it now would show a
                 locked door. --}}
            <p style="margin: 6px 0;">3. Until then, there is nothing to log into — the approval mail is what unlocks your account.</p>
        @else
            {{-- A renewal or an additional vehicle belongs to an existing
                 account, which can watch the status right away. --}}
            <p style="margin: 6px 0;">3. You can always follow the status on the
                <a href="{{ $dashboardUrl }}" style="color: #8B0000; font-weight: bold;">My Vehicle</a> page.</p>
        @endif

        <p style="color: #888; font-size: 12px; margin-top: 24px;">You do not need to reply to this message — it is an automated receipt from LAGDA — Batangas State University.</p>
    </div>
</body>
</html>
