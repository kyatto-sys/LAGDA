{{--
    STUDENT LOGIN PAGE (Breeze + additions): The main login — can use email OR SR code. (Has a hidden is_admin_login field for the admin path.)
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Login</title>
<!-- deploy-check 2026-09-30 -->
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
            <div class="sys-desc">Logging Automation for Gate-entry Data Acquisition System</div>
        </div>
        <span class="header-badge">Portal</span>
    </div>

    <div class="main">
        <div class="card">
            <div class="card-header">
                <div class="lock-badge">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <h2>Login</h2>
            </div>

            @if (session('notice'))
                <p class="notice-msg">{{ session('notice') }}</p>
            @endif

            @if (session('success'))
                <p class="success-msg">{{ session('success') }}</p>
            @endif

            @if (session('error'))
                <p class="err-msg">{{ session('error') }}</p>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="input-group">
                    <i class="fa-solid fa-envelope input-icon"></i>
                    <input type="text" name="email" placeholder="Email" value="{{ old('email') }}" required autofocus>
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

            <script>
                // ONE CLICK, ONE POST. A double-click on "Sign In" sent the
                // form twice, and the second one carried the token the
                // first one had already replaced — which is what put a
                // "Session Expired" page in front of somebody who had just
                // signed in. The button stands down after the first click.
                (function () {
                    var form = document.querySelector('form[method="POST"]');
                    if (!form) return;
                    form.addEventListener('submit', function () {
                        var btn = form.querySelector('button[type="submit"]');
                        if (!btn) return;
                        btn.disabled = true;
                        btn.style.opacity = '0.75';
                        btn.style.cursor = 'default';
                    });
                })();
            </script>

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
