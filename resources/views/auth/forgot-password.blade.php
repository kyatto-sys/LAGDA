{{--
    PAGE NG ESTUDYANTE (Breeze + dagdag): Forgot password — nagta-type ng email O SR code para makatanggap ng reset link.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Forgot Password</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/login.css'])
</head>
<body>

    <!-- Header -->
    <div class="header">
        <div class="logo">
            <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
        </div>
        <div class="header-text">
            <div class="univ-name">Batangas State University</div>
            <div class="univ-tag">The National Engineering University</div>
            <div class="sys-desc">Logging Automation for Gate-entry Acquisition System | User Portal</div>
        </div>
        <span class="header-badge">User Portal</span>
    </div>

    <!-- Main -->
    <div class="main">
        <div class="card">
            <div class="card-header">
                <div class="lock-badge">
                    <i class="fa-solid fa-circle-question"></i>
                </div>
                <h2>Forgot Password</h2>
            </div>

            <p class="info-msg">
                Enter your email address and we'll send you a password reset link.
            </p>

            @if (session('status'))
                <p class="success-msg">
                    {{ session('status') }}
                </p>
            @endif

            @if (session('error'))
                <p class="err-msg">
                    {{ session('error') }}
                </p>
            @endif

            @if ($errors->any())
                <p class="err-msg">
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
                    <i class="fa-solid fa-envelope input-icon"></i>
                    <input type="text" name="email" placeholder="Email Address or SR Code" value="{{ old('email') }}" required autofocus>
                </div>

                <button type="submit" class="btn-signin">Send Reset Link</button>

                <div class="links">
                    <a href="{{ route('login') }}">Back to Login</a>
                </div>

            </form>

            <div class="card-footer">
                <div class="tagline">Leading Innovations, Transforming Lives, Building the Nation</div>
                <div class="copyright">&copy; 2026 Batangas State University</div>
            </div>
        </div>
    </div>

</body>
</html>