<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Login</title>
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
            <h1>Batangas State University</h1>
            <p>Logging Automation for Gate-entry Acquisition System | User Panel</p>
        </div>
    </div>

    <!-- Main -->
    <div class="main">
        <div class="card">
            <h2>User Login</h2>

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
                    <input type="text" name="email" placeholder="SR-Code (e.g. 23-64458)" value="{{ old('email') }}" required autofocus>
                </div>

                <div class="input-group password-wrapper">
                    <input type="password" name="password" id="loginPassword" placeholder="Password" required>
                    <i class="fa-solid fa-eye toggle-pw" id="loginPwToggle" onclick="togglePassword('loginPassword','loginPwToggle')"></i>
                </div>
                <p class="hint">* Password is case sensitive</p>

                @if ($errors->any())
                    <p class="err-msg">
                        {{ $errors->first() }}
                    </p>
                @endif

                <button type="submit" class="btn-signin">Sign In</button>

                <div class="links">
                    <a href="{{ route('vehicle.register') }}">Register Vehicle</a>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="underline">Forgot Password?</a>
                    @endif
                </div>

            </form>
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