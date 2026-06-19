<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - First-Time Setup</title>
    @vite(['resources\css\first_time_setup.css'])
</head>
<body>

    <!-- Header -->
    <div class="topbar">
        <div class="topbar-left">
            <div class="logo">logo</div>
            <div class="header-text">
                <h1>Batangas State University</h1>
                <p>Logging Automation for Gate-entry Data Acquisition System | Student Panel</p>
            </div>
        </div>

        <div class="topbar-right">
            <div class="datetime">
                <span>{{ now()->format('l, n/j/Y') }}</span>
                <span>{{ now()->format('h:i:s A') }}</span>
            </div>
            <div class="divider"></div>
            <div class="user-info">
                <div class="avatar">👤</div>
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
                        <option value="CIT">CIT</option>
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
</script>
</body>
</html>