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
            <h1>Batangas State University</h1>
            <p>Logging Automation for Gate-entry Acquisition System | Guard Panel</p>
        </div>
    </div>

    <div class="main">
        <div class="card">
            <h2>Guard Login</h2>

            <form method="POST" action="{{ route('guard.login.post') }}">
                @csrf

                <div class="input-group">
                    <input type="text" name="email" placeholder="Email" value="{{ old('email') }}" required autofocus>
                </div>

                <div class="input-group password-wrapper">
                    <input type="password" name="password" id="guardPassword" placeholder="Password" required>
                    <i class="fa-solid fa-eye toggle-pw" id="guardPwToggle" onclick="togglePassword('guardPassword','guardPwToggle')"></i>
                </div>
                <p class="hint">* Password is case sensitive</p>

                @if ($errors->any())
                    <p class="err-msg">{{ $errors->first() }}</p>
                @endif

                <button type="submit" class="btn-signin">Sign In</button>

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
