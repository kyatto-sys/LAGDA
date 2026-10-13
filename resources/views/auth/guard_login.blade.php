{{--
    GUARD LOGIN PAGE: The separate login form for guards at the gate.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Guard Login</title>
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
            <div class="sys-desc">Logging Automation for Gate-entry Acquisition System | Guard Panel</div>
        </div>
        <span class="header-badge">Guard Panel</span>
    </div>

    <div class="main">
        <div class="card">
            <div class="card-header">
                <div class="lock-badge">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <h2>Guard Login</h2>
            </div>

            <form method="POST" action="{{ route('guard.login.post') }}">
                @csrf

                <div class="input-group">
                    <i class="fa-solid fa-envelope input-icon"></i>
                    <input type="text" name="email" placeholder="Email" value="{{ old('email') }}" required autofocus>
                </div>

                <div class="input-group password-wrapper">
                    <i class="fa-solid fa-key input-icon"></i>
                    <input type="password" name="password" id="guardPassword" placeholder="Password" required>
                    <i class="fa-solid fa-eye toggle-pw" id="guardPwToggle" onclick="togglePassword('guardPassword','guardPwToggle')"></i>
                </div>

                @if ($errors->any())
                    <p class="err-msg">{{ $errors->first() }}</p>
                @endif

                <button type="submit" class="btn-signin">Sign In</button>
            </form>

            <div class="card-footer">
                <div class="tagline">Leading Innovations, Transforming Lives, Building the Nation</div>
                <div class="copyright">&copy; 2026 Batangas State University</div>
            </div>
        </div>
    </div>

    <script>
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
