<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Reset Password</title>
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
                    <i class="fa-solid fa-key"></i>
                </div>
                <h2>Reset Password</h2>
            </div>

            @if (session('status'))
                <p class="success-msg">{{ session('status') }}</p>
            @endif

            <form method="POST" action="{{ route('password.store') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                <div class="input-group">
                    <i class="fa-solid fa-envelope input-icon"></i>
                    <input type="email" name="email" placeholder="Email Address" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username">
                </div>

                <div class="input-group password-wrapper">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input type="password" name="password" id="resetPassword" placeholder="New Password" required autocomplete="new-password">
                    <i class="fa-solid fa-eye toggle-pw" id="resetPwToggle" onclick="togglePassword('resetPassword','resetPwToggle')"></i>
                </div>
                <p class="hint">* Password is case sensitive</p>

                <div class="input-group password-wrapper">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input type="password" name="password_confirmation" id="resetPasswordConfirm" placeholder="Confirm New Password" required autocomplete="new-password">
                    <i class="fa-solid fa-eye toggle-pw" id="resetPwConfirmToggle" onclick="togglePassword('resetPasswordConfirm','resetPwConfirmToggle')"></i>
                </div>

                @if ($errors->any())
                    <p class="err-msg">
                        {{ $errors->first() }}
                    </p>
                @endif

                <button type="submit" class="btn-signin">Reset Password</button>

                <div class="links">
                    <a href="{{ route('login') }}">Back to Login</a>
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
