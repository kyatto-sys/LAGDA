{{--
    EMAIL (Plain text): The plain-text version of the vehicle added email.
--}}
Hello {{ $studentName }},

A new vehicle has been added to your LAGDA account. You now have {{ $vehicleCount }} registered vehicle(s).

Plate Number: {{ $plateNumber }}
Sticker Number: {{ $stickerNumber }}

You can use your existing login credentials (SR-Code and password) to access your account and manage your vehicles.

Log in here: {{ route('login') }}

This is an automated message from LAGDA — Batangas State University. Do not reply to this email.