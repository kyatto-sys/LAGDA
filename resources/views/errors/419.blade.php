{{--
    ERROR PAGE: 419 (Session expired) — displayed when the user's session has expired (usually during login).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Page Expired</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/login.css'])
</head>
<body>

    <div class="header">
        <div class="logo">
            <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
        </div>
        <div class="header-text">
            <div class="univ-name">Batangas State University - JPLPC Malvar</div>
            <div class="univ-tag">The National Engineering University</div>
            <div class="sys-desc">Logging Automation for Gate-entry Acquisition System | User Portal</div>
        </div>
        <span class="header-badge">User Portal</span>
    </div>

    <div class="main">
        <div class="card">
            <div class="card-header">
                <div class="lock-badge">
                    <i class="fa-solid fa-hourglass-end"></i>
                </div>
                <h2>Session Expired</h2>
            </div>

            <p class="info-msg">
                Your session has expired. Please log in again to continue.
            </p>

            <a href="{{ route('login') }}" class="btn-signin" style="display:block; text-align:center; text-decoration:none;">Go to Login</a>

            <div class="card-footer">
                <div class="tagline">Leading Innovations, Transforming Lives, Building the Nation</div>
                <div class="copyright">&copy; {{ date('Y') }} Batangas State University. All Rights Reserved.</div>
            </div>
        </div>
    </div>

</body>
</html>
