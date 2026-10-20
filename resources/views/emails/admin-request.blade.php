{{--
    EMAIL (HTML): A new request was filed — the admin's heads-up.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New {{ $requestType }} Request</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f5f5f5; padding: 40px;">
    <div style="max-width: 560px; margin: auto; background: white; border-radius: 12px; padding: 32px; box-shadow: 0 2px 12px rgba(0,0,0,0.1);">
        <h2 style="color: #8B0000; margin-top: 0;">New {{ $requestType }} Request</h2>
        <p>A student filed a <strong>{{ $requestType }}</strong> application in the LAGDA panel.</p>

        <div style="background: #f9f9f9; border-radius: 8px; padding: 16px; margin: 20px 0;">
            <p style="margin: 6px 0;"><strong>Student:</strong> {{ $studentName }}</p>
            <p style="margin: 6px 0;"><strong>SR Code:</strong> {{ $srCode }}</p>
            <p style="margin: 6px 0;"><strong>Vehicle Type:</strong> {{ $vehicleType }}</p>
            <p style="margin: 6px 0;"><strong>Plate Number:</strong> {{ $plateNumber }}</p>
            <p style="margin: 6px 0;"><strong>Documents Uploaded:</strong> {{ $documentCount }}</p>
            <p style="margin: 6px 0;"><strong>Submitted:</strong> {{ $submittedAt }}</p>
        </div>

        <p><a href="{{ $reviewUrl }}" style="display: inline-block; background: #8B0000; color: white; padding: 10px 24px; border-radius: 50px; text-decoration: none; font-weight: bold;">Review this request</a></p>

        <p style="color: #888; font-size: 12px; margin-top: 24px;">This is an automated message from LAGDA — Batangas State University.</p>
    </div>
</body>
</html>
