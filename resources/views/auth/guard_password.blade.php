{{--
    GUARD PAGE: The guard's OWN account — change the display name and the
    password. The current password is required before a new one is accepted,
    and the new one must be strong: the same rule a student meets when they
    set up their account (8+ characters, upper + lower + a number + a symbol).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Update Account</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css'])
    @vite(['resources/css/guard_responsive.css'])
    <style>
        .password-wrapper { position: relative; }
        .password-wrapper input { padding-right: 42px; }
        .toggle-pw {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #999;
            font-size: 16px;
        }
        .toggle-pw:hover { color: #555; }
        .pw-hint {
            display: block;
            margin-top: 6px;
            font-size: 12px;
            color: #6b7280;
            line-height: 1.4;
        }
        .account-form-wrap { width: 100%; max-width: 560px; }
    </style>
</head>
<body>

    {{-- ===== MOBILE HEADER ===== --}}
    <div class="header guard-mobile-header">
        <div class="header-left">
            <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU"></div>
            <div class="header-text">
                <h1>Batangas State University - JPLPC Malvar</h1>
                <div class="univ-tag">The National Engineering University</div>
                <p>Logging Automation for Gate-entry Data Acquisition System | Guard Panel</p>
            </div>
        </div>
        <div class="header-right">
            <form method="POST" action="{{ route('guard.logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>

    <div class="header">
        <div class="header-left">
            <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo"></div>
            <div class="header-text">
                <h1>Batangas State University - JPLPC Malvar</h1>
                <div class="univ-tag">The National Engineering University</div>
                <p>Logging Automation for Gate-entry Data Acquisition System | Guard Panel</p>
            </div>
        </div>
        <div class="header-right">
            @include('partials.admin_sidebar_toggle')
            <div class="user-info">
                <div class="user-avatar"><i class="fa-solid fa-circle-user"></i></div>
                <div class="user-name">Hello<br><strong>Guard!</strong></div>
            </div>
            <div class="datetime">
                <span id="date"></span><br>
                <span id="time"></span>
            </div>
            <form method="POST" action="{{ route('guard.logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>

    <div class="layout">

@include('partials.guard_sidebar')

        <div class="main main--centered">
            <div class="account-form-wrap">

                @if(session('success'))
                    <div class="alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert-error">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert-error">
                        <ul style="margin:0; padding-left:18px;">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="card">
                    <h2>Guard Account</h2>

                    <form method="POST" action="{{ route('guard.password.post') }}">
                        @csrf

                        <div class="input-group">
                            <label>Display Name</label>
                            <input type="text" name="name" value="{{ auth('guard')->user()->name }}">
                        </div>

                        <div class="input-group">
                            <label>Current Password <span class="required">*</span></label>
                            <div class="password-wrapper">
                                <input type="password" name="current_password" id="currentPassword" autocomplete="current-password" required>
                                <i class="fa-solid fa-eye toggle-pw" onclick="togglePassword('currentPassword', this)"></i>
                            </div>
                        </div>

                        <div class="input-group">
                            <label>New Password <span class="required">*</span></label>
                            <div class="password-wrapper">
                                <input type="password" name="new_password" id="newPassword" autocomplete="new-password" required title="Password must not contain spaces." oninput="this.value=this.value.replace(/\s/g,'')">
                                <i class="fa-solid fa-eye toggle-pw" onclick="togglePassword('newPassword', this)"></i>
                            </div>
                            <span class="pw-hint">{{ \App\Rules\StrongPassword::hint() }}</span>
                        </div>

                        <div class="input-group">
                            <label>Confirm New Password <span class="required">*</span></label>
                            <div class="password-wrapper">
                                <input type="password" name="new_password_confirmation" id="confirmPassword" autocomplete="new-password" required title="Password must not contain spaces." oninput="this.value=this.value.replace(/\s/g,'')">
                                <i class="fa-solid fa-eye toggle-pw" onclick="togglePassword('confirmPassword', this)"></i>
                            </div>
                        </div>

                        <button type="submit" class="btn-save">Save Changes</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <nav class="guard-nav">
        <a href="{{ route('guard.records') }}"><i class="fa-solid fa-folder"></i><span>Records</span></a>
        <a href="{{ route('guard.scan_qr') }}"><i class="fa-solid fa-qrcode"></i><span>Scan QR</span></a>
        <a href="{{ route('guard.frames') }}"><i class="fa-solid fa-eye"></i><span>Frames</span></a>
        <a href="{{ route('guard.password') }}" class="active"><i class="fa-solid fa-key"></i><span>Account</span></a>
    </nav>

    <script>
        function togglePassword(inputId, icon) {
            var input = document.getElementById(inputId);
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

        function updateDateTime() {
            const now = new Date();
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'numeric', day: 'numeric' };
            const dEl = document.getElementById('date');
            const tEl = document.getElementById('time');
            if (dEl) dEl.textContent = now.toLocaleDateString('en-US', dateOptions);
            if (tEl) tEl.textContent = now.toLocaleTimeString('en-US');
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);
    </script>

</body>
</html>