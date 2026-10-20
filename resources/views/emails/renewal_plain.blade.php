{{--
    EMAIL (Plain text): The plain-text version of the renewal approved email.
--}}
Hello {{ $studentName }},

Your vehicle renewal has been approved. The sticker is now valid until {{ $validUntil }}.

SR Code: {{ $srCode }}
Plate Number: {{ $plateNumber }}
Sticker Number: {{ $stickerNumber }}
Valid Until: {{ $validUntil }}

Continue using your existing login credentials (SR-Code and password) — the renewal changed nothing about them.

Log in here: {{ route('login') }}

This is an automated message from LAGDA — Batangas State University. Do not reply to this email.
