{{--
    EMAIL (Plain text): Ang plain-text na bersyon ng additional vehicle email (para sa mga email client na hindi nagre-render ng HTML).
--}}
Hello {{ $studentName }},

Your application for an additional vehicle has been {{ $action }}.

Plate Number: {{ $plateNumber }}
@if($action === 'approved')Sticker Number: {{ $stickerNumber }}@endif

@if($action === 'approved')
You can now use this vehicle for entry. Your existing login credentials remain the same.

Go to Dashboard: {{ route('login') }}
@else
If you have any questions, please contact the administration office.
@endif

This is an automated message from LAGDA — Batangas State University.
