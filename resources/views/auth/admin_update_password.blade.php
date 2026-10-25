{{--
    ADMIN PAGE: The update account page — username and password can be changed (current password required).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Update Password</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css'])
    @vite(['resources/css/header_sidebar.css'])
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
    </style>
</head>
<body>
 
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <div class="logo">
                <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
            </div>
            <div class="header-text">
                <h1>Batangas State University - JPLPC Malvar</h1>
                <div class="univ-tag">The National Engineering University</div>
                <p>Logging Automation for Gate-entry Data Acquisition System | Admin Panel</p>
            </div>
        </div>
        <div class="header-right">
            @include('partials.admin_sidebar_toggle')
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fa-solid fa-circle-user"></i>
                </div>
                <div class="user-name">
                    Hello<br>
                    <strong>{{ auth('admin')->user()->name ?? 'Admin' }}!</strong>
                </div>
            </div>
            <div class="datetime">
                <span id="date"></span><br>
                <span id="time"></span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>
 
 
    <div class="layout">
 
        <!-- Sidebar -->
@include('partials.admin_sidebar')
 
        <!-- Main Content -->
        <div class="main main--centered">
            <div class="card">
                <h2>Update Admin Account</h2>

                {{-- CONSISTENT FEEDBACK: whatever happens on save, a banner
                     answers — green for what was saved, red for what was
                     not (wrong current password, weak password, nothing
                     submitted). Silence is not an outcome here. --}}
                @if(session('success'))
                    <div class="alert-success">{{ session('success') }}</div>
                @elseif(session('error'))
                    <div class="alert-error">{{ session('error') }}</div>
                @elseif($errors->any())
                    <div class="alert-error">
                        @foreach($errors->all() as $msg)
                            {{ $msg }}<br>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.update_password.post') }}">
                    @csrf

                    <div class="input-group">
                        <label>New Username</label>
                        <input type="text" name="username" placeholder="" value="{{ old('username') }}">
                    </div>

                    <div class="input-group">
                        <label>Old Password <span class="required">*</span></label>
                        <div class="password-wrapper">
                            <input type="password" name="old_password" id="oldPassword" required>
                            <i class="fa-solid fa-eye toggle-pw" id="oldPasswordToggle" onclick="togglePassword('oldPassword','oldPasswordToggle')"></i>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>New Password <span class="required">*</span></label>
                        <div class="password-wrapper">
                            <input type="password" name="new_password" id="newPassword" required title="Password must not contain spaces." oninput="this.value=this.value.replace(/\s/g,'')">
                            <i class="fa-solid fa-eye toggle-pw" id="newPasswordToggle" onclick="togglePassword('newPassword','newPasswordToggle')"></i>
                        </div>
                        <span class="pw-hint">{{ \App\Rules\StrongPassword::hint() }}</span>
                    </div>

                    <div class="input-group">
                        <label>Confirm New Password <span class="required">*</span></label>
                        <div class="password-wrapper">
                            <input type="password" name="new_password_confirmation" id="confirmPassword" required title="Password must not contain spaces." oninput="this.value=this.value.replace(/\s/g,'')">
                            <i class="fa-solid fa-eye toggle-pw" id="confirmPasswordToggle" onclick="togglePassword('confirmPassword','confirmPasswordToggle')"></i>
                        </div>
                    </div>

                    <button type="submit" class="btn-save">Save Changes</button>
                </form>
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

        function updateDateTime() {
            const now = new Date();
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'numeric', day: 'numeric' };
            document.getElementById('date').textContent = now.toLocaleDateString('en-US', dateOptions);
            document.getElementById('time').textContent = now.toLocaleTimeString('en-US');
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);
    </script>
 
</body>
</html>