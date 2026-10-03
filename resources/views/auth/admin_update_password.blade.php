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
</head>
<body>
 
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <div class="logo">
                <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
            </div>
            <div class="header-text">
                <h1>Batangas State University</h1>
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
        <div class="main">
            <div class="card">
                <h2>Update Admin Account</h2>
 
                <form method="POST" action="{{ route('admin.update_password.post') }}">
                    @csrf
    
                    <div class="input-group">
                        <label>New Username</label>
                        <input type="text" name="username" placeholder="">
                    </div>

                    <div class="input-group">
                        <label>Old Password <span class="required">*</span></label>
                        <input type="password" name="old_password" required>
                    </div>

                    <div class="input-group">
                        <label>New Password <span class="required">*</span></label>
                        <input type="password" name="new_password" required>
                    </div>

                    <div class="input-group">
                        <label>Confirm New Password <span class="required">*</span></label>
                        <input type="password" name="new_password_confirmation" required>
                    </div>

                    <button type="submit" class="btn-save">Save Changes</button>
                </form>
            </div>
        </div>
 
    </div>
 
    <script>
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