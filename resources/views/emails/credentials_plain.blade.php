{{--
    EMAIL (Plain text): The plain-text version of the credentials email.
--}}
Hello {{ $srCode }},

Your vehicle registration has been approved. You can now log in to your account using the credentials below:

Username (SR-Code): {{ $srCode }}
Password: {{ $password }}

Log in here: {{ route('login') }}

Please change your password after your first login for security purposes.