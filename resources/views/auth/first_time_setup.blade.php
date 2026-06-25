<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - First-Time Setup</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources\css\header_sidebar.css'])
    @vite(['resources\css\first_time_setup.css'])
</head>
<body>

    <!-- Header -->
    <div class="header">
        <div class="logo">
            <img src="{{ Vite::asset('resources/assets/logo.png') }}" alt="BatStateU Logo">
        </div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <p>Logging Automation for Gate-entry Acquisition System | User Panel</p>
        </div>

        <div class="header-right">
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
                    <strong>{{ auth()->user()->name ?? 'Student' }}!</strong>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>
 

    <!-- Main -->
    <div class="main">
        <div class="setup-card">

            <div class="setup-title">
                <h2>FIRST-TIME SETUP</h2>
            </div>

            <p class="setup-desc">
                This account requires immediate setup before it can access dashboard functions. Complete all tasks below.
            </p>

            <form method="POST" action="{{ route('setup.complete') }}" enctype="multipart/form-data">
                @csrf

                <div class="form-row">
                    <label>Update your Password:</label>
                    <input type="password" name="password" placeholder="Enter New Password" required>
                </div>

                <div class="form-row">
                    <label>Confirm Password:</label>
                    <input type="password" name="password_confirmation" placeholder="Confirm New Password" required>
                </div>

                <div class="form-row">
                    <label>Upload your Photo</label>
                    <div class="file-input-wrapper">
                        <label class="file-btn">
                            Choose File
                            <input type="file" name="photo" accept="image/*" required>
                        </label>
                        <span class="file-name">No chosen file</span>
                    </div>
                </div>

                <div class="form-row">
                    <label>Choose Department</label>
                    <select name="department" required>
                        <option value="" disabled selected>Select Department</option>
                        <option value="CICS">CICS</option>
                        <option value="CABEIHM">CABEIHM</option>
                        <option value="CIT">CEcT</option>
                        <option value="CTE">CTE</option>
                        <option value="CAS">CAS</option>
                    </select>
                </div>

                @if ($errors->any())
                    <p style="color:#8B0000; text-align:center; font-size:13px; margin-bottom:10px;">
                        {{ $errors->first() }}
                    </p>
                @endif

                <button type="submit" class="btn-submit">Submit</button>

            </form>
        </div>
    </div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const fileInput = document.querySelector('input[name="photo"]');
        const fileNameSpan = document.querySelector('.file-name');

        fileInput.addEventListener('change', function () {
            if (fileInput.files.length > 0) {
                fileNameSpan.textContent = fileInput.files[0].name;
            } else {
                fileNameSpan.textContent = 'No chosen file';
            }
        });
    });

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