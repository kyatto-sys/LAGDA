<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - User Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/login.css'])
</head>
<body>

    <div class="header">
        <div class="logo">
            <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
        </div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <p class="tagline">The National Engineering University</p>
            <p>Logging Automation for Gate-entry Data Acquisition System</p>
        </div>
        <div class="header-badge">
            <i class="fa-solid fa-shield-halved"></i> User Portal
        </div>
    </div>

    <div class="main">
        <div class="card">
            <div class="card-header">
                <div class="lock-icon">
                    <i class="fa-solid fa-lock"></i>
                </div>
                <h2>Student Login</h2>
                <span class="secure-tag"><i class="fa-solid fa-shield"></i> Secured Access</span>
            </div>

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <input type="hidden" name="is_admin_login" value="0">

                @if ($errors->any())
                    <div class="error-msg">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="input-group">
                    <i class="fa-solid fa-id-card input-icon"></i>
                    <input type="text" name="email" placeholder="SR Code (e.g. 23-64458)" value="{{ old('email') }}" required autofocus>
                </div>

                <div class="input-group">
                    <i class="fa-solid fa-key input-icon"></i>
                    <input type="password" name="password" id="user-password" placeholder="Password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword('user-password', this)">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>

                <button type="submit" class="btn-signin">Sign In</button>
            </form>

            <div class="links">
                <a href="{{ route('vehicle.register') }}">Register Vehicle</a>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="underline">Forgot Password?</a>
                @endif
            </div>

            <div class="login-footer">
                <p class="vision">Leading Innovations, Transforming Lives, Building the Nation</p>
                <p>&copy; {{ date('Y') }} Batangas State University. All rights reserved.</p>
                <span class="ssl-badge"><i class="fa-solid fa-lock"></i> SSL Secured Connection</span>
            </div>
        </div>
    </div>

</body>
<script>
    function togglePassword(id, btn) {
        const input = document.getElementById(id);
        const icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'fa-regular fa-eye-slash';
        } else {
            input.type = 'password';
            icon.className = 'fa-regular fa-eye';
        }
    }
</script>
</html>
