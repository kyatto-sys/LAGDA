{{--
    STUDENT PAGE (First login): The SETUP form — where the student sets their own password, photo (so the guard can recognize them), and department/college.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - First-Time Setup</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/header_sidebar.css'])
    @vite(['resources/css/first_time_setup.css'])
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
                <p>Logging Automation for Gate-entry Acquisition System | User Panel</p>
            </div>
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
                    <strong>{{ strtok(auth()->user()->name ?? 'Student', ' ') }}!</strong>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>

    @include('partials.inactivity_warning')

    <!-- Main -->
    <div class="main">
        <div class="setup-card">

            <div class="setup-title">
                <h2>FIRST-TIME SETUP</h2>
            </div>

            <p class="setup-desc">
                This account requires immediate setup before it can access dashboard functions. Complete all tasks below.
            </p>

            <form id="setupForm" method="POST" action="{{ route('setup.complete') }}" enctype="multipart/form-data">
                @csrf

                <div class="form-row">
                    <label>Update your Password:</label>
                    <div class="pwd-wrapper">
                        <input type="password" name="password" placeholder="Enter New Password" required id="pwdField" title="Password must not contain spaces." oninput="this.value=this.value.replace(/\s/g,'')">
                        <i class="fa-regular fa-eye" id="pwdToggle" onclick="togglePwd('pwdField','pwdToggle')"></i>
                    </div>
                    <ul class="pwd-requirements" id="pwdRequirements">
                        <li id="req-length">At least 8 characters</li>
                        <li id="req-upper">At least 1 uppercase letter</li>
                        <li id="req-lower">At least 1 lowercase letter</li>
                        <li id="req-digit">At least 1 digit</li>
                        <li id="req-special">At least 1 special character (!@#$%^&amp;*)</li>
                        <li id="req-nospace">Password must not contain spaces</li>
                    </ul>
                </div>

                <div class="form-row">
                    <label>Confirm Password:</label>
                    <div class="pwd-wrapper">
                        <input type="password" name="password_confirmation" placeholder="Confirm New Password" required id="pwdConfirmField" title="Password must not contain spaces." oninput="this.value=this.value.replace(/\s/g,'')">
                        <i class="fa-regular fa-eye" id="pwdConfirmToggle" onclick="togglePwd('pwdConfirmField','pwdConfirmToggle')"></i>
                    </div>
                    <span id="pwdMatchMsg" style="font-size: 12px; margin-top: 4px; display: block;"></span>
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
                            <option value="CET">College of Engineering and Technology - JPLPC Malvar Campus</option>
                            <option value="CTE">College of Teacher Education - JPLPC Malvar Campus</option>
                            <option value="CABEIHM">College of Accountancy, Business, Economics and International Hospitality Management - JPLPC Malvar Campus</option>
                            <option value="CICS">College of Informatics and Computing Sciences - JPLPC Malvar Campus</option>
                            <option value="CAS">College of Arts and Sciences - JPLPC Malvar Campus</option>
                            <option value="CCJE">College of Criminal Justice Education - JPLPC Malvar Campus</option>
                        </select>
                </div>

                @if ($errors->any())
                    <p class="err-msg">
                        {{ $errors->first() }}
                    </p>
                @endif

                <button type="submit" class="btn-submit">Submit</button>

            </form>
        </div>
    </div>
<script>
    function togglePwd(fieldId, iconId) {
        var f = document.getElementById(fieldId);
        var i = document.getElementById(iconId);
        if (f.type === 'password') { f.type = 'text'; i.className = 'fa-regular fa-eye-slash'; }
        else { f.type = 'password'; i.className = 'fa-regular fa-eye'; }
    }

    function validatePassword() {
        var pwd = document.getElementById('pwdField').value;
        var confirm = document.getElementById('pwdConfirmField').value;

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
        document.getElementById('pwdField').addEventListener('input', validatePassword);
        document.getElementById('pwdConfirmField').addEventListener('input', validatePassword);

        // Validate on submit
        document.querySelector('#setupForm').addEventListener('submit', function (e) {
            if (!validatePassword()) {
                e.preventDefault();
                alert('Please meet all password requirements before submitting.');
            }
        });

        const fileInput = document.querySelector('input[name="photo"]');
        const fileNameSpan = document.querySelector('.file-name');

        function compressImageFile(file, callback) {
            if (!file || !file.type.startsWith('image/')) { callback(file); return; }
            const img = new Image();
            const url = URL.createObjectURL(file);
            img.onload = function () {
                URL.revokeObjectURL(url);
                const maxDim = 1024;
                const scale = Math.min(1, maxDim / Math.max(img.width, img.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(img.width * scale));
                canvas.height = Math.max(1, Math.round(img.height * scale));
                canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
                canvas.toBlob(function (blob) {
                    if (!blob || blob.size >= file.size) { callback(file); return; }
                    callback(new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }));
                }, 'image/jpeg', 0.8);
            };
            img.onerror = function () { URL.revokeObjectURL(url); callback(file); };
            img.src = url;
        }

        fileInput.addEventListener('change', function () {
            if (fileInput.files.length === 0) {
                fileNameSpan.textContent = 'No chosen file';
                return;
            }
            const original = fileInput.files[0];
            fileNameSpan.textContent = 'Compressing…';
            compressImageFile(original, function (compressed) {
                if (compressed !== original) {
                    const dt = new DataTransfer();
                    dt.items.add(compressed);
                    fileInput.files = dt.files;
                }
                const kb = Math.round(compressed.size / 1024);
                fileNameSpan.textContent = compressed.name + ' (' + kb + ' KB)';
            });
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