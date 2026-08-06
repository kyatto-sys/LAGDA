{{--
    LOGIN PAGE NG ESTUDYANTE (Breeze + dagdag): Ang pangunahing login — pwedeng email O SR code. (May hidden is_admin_login field para sa admin path.)
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - User Login</title>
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
            <div class="univ-name">Batangas State University</div>
            <div class="univ-tag">The National Engineering University</div>
            <div class="sys-desc">Logging Automation for Gate-entry Acquisition System | User Portal</div>
        </div>
        <span class="header-badge">User Portal</span>
    </div>

    <div class="main">
        <div class="card">
            <div class="card-header">
                <div class="lock-badge">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <h2>User Login</h2>
            </div>

            @if (session('success'))
                <p class="success-msg">{{ session('success') }}</p>
            @endif

            @if (session('error'))
                <p class="err-msg">{{ session('error') }}</p>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <input type="hidden" name="is_admin_login" value="0">

                <div class="input-group">
                    <i class="fa-solid fa-id-card input-icon"></i>
                    <input type="text" name="email" placeholder="SR-Code (e.g. 23-64458)" value="{{ old('email') }}" required autofocus>
                </div>

                <div class="input-group password-wrapper">
                    <i class="fa-solid fa-key input-icon"></i>
                    <input type="password" name="password" id="loginPassword" placeholder="Password" required>
                    <i class="fa-solid fa-eye toggle-pw" id="loginPwToggle" onclick="togglePassword('loginPassword','loginPwToggle')"></i>
                </div>

                @if ($errors->any())
                    <p class="err-msg">
                        {{ $errors->first() }}
                    </p>
                @endif

                <button type="submit" class="btn-signin">Sign In</button>

                <div class="links">
                    <a href="{{ route('vehicle.register') }}">Register Vehicle</a>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}">Forgot Password?</a>
                    @endif
                </div>
            </form>

            <div class="card-footer">
                <div class="tagline">Leading Innovations, Transforming Lives, Building the Nation</div>
                <div class="copyright">&copy; 2026 Batangas State University</div>
            </div>
        </div>
    </div>

    <script>
        sessionStorage.removeItem('stickerExpiredSeen');

        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon  = document.getElementById(iconId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>
