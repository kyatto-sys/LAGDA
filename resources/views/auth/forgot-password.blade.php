<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Forgot Password</title>
    @vite(['resources/css/login.css'])
</head>
<body>

    <!-- Header -->
    <div class="header">
        <div class="logo">
            <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
        </div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <p>Logging Automation for Gate-entry Acquisition System | User Panel</p>
        </div>
    </div>

    <!-- Main -->
    <div class="main">
        <div class="card">
            <h2>Forgot Password</h2>

            <p style="text-align:center; font-size:13px; color:#555; margin-bottom:20px;">
                Enter your email address and we'll send you a password reset link.
            </p>

            @if (session('status'))
                <p style="color:green; text-align:center; font-size:13px; margin-bottom:10px;">
                    {{ session('status') }}
                </p>
            @endif

            @if (session('error'))
                <p style="color:#8B0000; text-align:center; font-size:13px; margin-bottom:10px;">
                    {{ session('error') }}
                </p>
            @endif

            @if ($errors->any())
                <p style="color:#8B0000; text-align:center; font-size:13px; margin-bottom:10px;">
                    @if (str_contains($errors->first(), 'throttled'))
                        Please wait a moment before trying again.
                    @else
                        Failed to send reset email. Please try again.
                    @endif
                </p>
            @endif


            <form method="POST" action="{{ route('password.email') }}">
                @csrf

                <div class="input-group">
                    <input type="email" name="email" placeholder="Email Address" value="{{ old('email') }}" required autofocus>
                </div>

                <button type="submit" class="btn-signin">Send Reset Link</button>

                <div class="links">
                    <a href="{{ route('login') }}">Back to Login</a>
                </div>

            </form>
        </div>
    </div>

</body>
</html>