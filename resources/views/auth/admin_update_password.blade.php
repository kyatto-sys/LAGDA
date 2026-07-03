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
        <div class="logo">
            <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
        </div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <p>Logging Automation for Gate-entry Acquisition System | Admin Panel</p>
        </div>
        
        <div class="header-right">
            @include('partials.admin_sidebar_toggle')
            <div class="datetime">
                <span id="date"></span><br>
                <span id="time"></span>
            </div>
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fa-solid fa-circle-user"></i>
                </div>
                <div>
                    Hello<br>
                    <strong>Admin!</strong>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>
 
 
    <div class="layout">
 
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-top">
                <div class="sidebar-group-label">Reports</div>
                <ul>
                    <li><a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-chart-simple"></i><span>Monthly Summary</span></a></li>
                </ul>
                <div class="sidebar-divider"></div>
                <div class="sidebar-group-label">Records</div>
                <ul>
                    <li><a href="{{ route('admin.manage_records') }}"><i class="fa-solid fa-address-card"></i><span>Manage Records</span></a></li>
                    <li><a href="{{ route('admin.flagged_entries') }}"><i class="fa-solid fa-flag"></i><span>Flagged Entries</span></a></li>
                    <li><a href="{{ route('admin.verify_document') }}"><i class="fa-solid fa-file-circle-check"></i><span>Verify Document</span></a></li>
                </ul>
                <div class="sidebar-divider"></div>
                <div class="sidebar-group-label">Accounts</div>
                <ul>
                    <li><a href="{{ route('admin.manage_accounts') }}"><i class="fa-solid fa-users"></i><span>Manage Account</span></a></li>
                </ul>
                <div class="sidebar-divider"></div>
                <div class="sidebar-group-label">System</div>
                <ul>
                    <li><a href="{{ route('admin.temp_qrcode') }}"><i class="fa-solid fa-qrcode"></i><span>Temporary QR Code</span></a></li>
                    <li><a href="{{ route('admin.captured_frames') }}"><i class="fa-solid fa-camera"></i><span>Captured Frames</span></a></li>
                </ul>
            </div>
            <div class="sidebar-bottom">
                <div class="sidebar-divider"></div>
                <ul>
                    <li class="active"><a href="{{ route('admin.update_password') }}"><i class="fa-solid fa-key"></i><span>Update Password</span></a></li>
                </ul>
            </div>
        </div>
 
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
                        <label>Old Password</label>
                        <input type="password" name="old_password" placeholder="">
                    </div>
 
                    <div class="input-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" placeholder="">
                    </div>
 
                    <div class="input-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="new_password_confirmation" placeholder="">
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