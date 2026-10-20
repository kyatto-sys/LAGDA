{{--
    STUDENT PAGE (Breeze): Reset password — where the new password is set after clicking the link in the email.
--}}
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
            <div class="univ-name">Batangas State University - JPLPC Malvar</div>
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
                    <input type="password" name="password" id="resetPassword" placeholder="New Password" required autocomplete="new-password" title="Password must not contain spaces." oninput="this.value=this.value.replace(/\s/g,'')">
                    <i class="fa-solid fa-eye toggle-pw" id="resetPwToggle" onclick="togglePassword('resetPassword','resetPwToggle')"></i>
                </div>
                <ul class="pwd-requirements" id="pwdRequirements">
                    <li id="req-length">At least 8 characters</li>
                    <li id="req-upper">At least 1 uppercase letter</li>
                    <li id="req-lower">At least 1 lowercase letter</li>
                    <li id="req-digit">At least 1 digit</li>
                    <li id="req-special">At least 1 special character (!@#$%^&amp;*)</li>
                    <li id="req-nospace">Password must not contain spaces</li>
                </ul>

                <div class="input-group password-wrapper">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input type="password" name="password_confirmation" id="resetPasswordConfirm" placeholder="Confirm New Password" required autocomplete="new-password" title="Password must not contain spaces." oninput="this.value=this.value.replace(/\s/g,'')">
                    <i class="fa-solid fa-eye toggle-pw" id="resetPwConfirmToggle" onclick="togglePassword('resetPasswordConfirm','resetPwConfirmToggle')"></i>
                </div>
                <span id="pwdMatchMsg" style="font-size: 12px; margin-top: -8px; margin-bottom: 10px; display: block;"></span>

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

        function validatePassword() {
            var pwd = document.getElementById('resetPassword').value;
            var confirm = document.getElementById('resetPasswordConfirm').value;

            var checks = {
                'req-length': pwd.length >= 8,
                'req-upper': /[A-Z]/.test(pwd),
                'req-lower': /[a-z]/.test(pwd),
                'req-digit': /\d/.test(pwd),
                'req-special': /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(pwd),
                'req-nospace': !/\s/.test(pwd),
            };

            for (var id in checks) {
                var el = document.getElementById(id);
                if (el) {
                    el.style.color = checks[id] ? 'green' : '#b00';
                }
            }

            var matchMsg = document.getElementById('pwdMatchMsg');
            if (confirm.length > 0) {
                if (pwd === confirm) {
                    matchMsg.textContent = 'Passwords match';
                    matchMsg.style.color = 'green';
                } else {
                    matchMsg.textContent = 'Passwords do not match';
                    matchMsg.style.color = '#b00';
                }
            } else {
                matchMsg.textContent = '';
            }

            var allMet = Object.values(checks).every(Boolean);
            return allMet && pwd === confirm;
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.getElementById('resetPassword').addEventListener('input', validatePassword);
            document.getElementById('resetPasswordConfirm').addEventListener('input', validatePassword);

            document.querySelector('form').addEventListener('submit', function (e) {
                if (!validatePassword()) {
                    e.preventDefault();
                    alert('Please meet all password requirements before submitting.');
                }
            });
        });
    </script>
</body>
</html>
