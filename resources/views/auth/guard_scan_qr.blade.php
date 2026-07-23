<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>LAGDA - Scan QR Code</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    @vite(['resources/css/guard_responsive.css'])
    <style>
        .alert-error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; border-radius: 8px; padding: 10px 14px; font-size: 13px; margin-bottom: 16px; text-align: center; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 8px; padding: 10px 14px; font-size: 13px; margin-bottom: 16px; text-align: center; }

        .scan-box {
            width: 100%; background: #000; border-radius: 14px; overflow: hidden;
            position: relative;
        }
        .scan-box video { width: 100% !important; display: block; }

        #deskScannerBox { aspect-ratio: 1/1; max-width: 480px; margin: 0 auto 16px; }
        #mobScannerBox { border-radius: 10px; min-height: 250px; }

        .scan-loading {
            position: absolute; inset: 0; display: flex; flex-direction: column;
            align-items: center; justify-content: center; gap: 12px;
            color: rgba(255,255,255,0.5); font-size: 13px; background: #111;
        }
        .scan-loading i { font-size: 28px; animation: pulse 1.5s infinite; }
        @keyframes pulse { 0%,100% { opacity: 0.4; } 50% { opacity: 1; } }

        .scan-error-msg {
            position: absolute; inset: 0; display: none; flex-direction: column;
            align-items: center; justify-content: center; gap: 8px;
            color: #f87171; font-size: 13px; background: #111; padding: 20px; text-align: center;
        }
        .scan-error-msg i { font-size: 32px; }

        .scan-hint-bar {
            text-align: center; padding: 8px 14px; font-size: 12px; color: #9ca3af;
            background: #1a1a1a; border-top: 1px solid #333;
        }

        /* Desktop wrapper */
        .scan-desktop-wrap { max-width: 520px; margin: 0 auto; padding: 0 16px; }
        .manual-input-wrap { margin-top: 16px; padding: 16px 20px; background: #f9fafb; border: 1.5px solid #e5e7eb; border-radius: 12px; }
        .manual-label { display: block; font-size: 13px; font-weight: 700; color: #374151; margin-bottom: 8px; }
        .manual-input-row { display: flex; gap: 10px; }
        .manual-input {
            flex: 1; padding: 12px 16px; border: 1.5px solid #d1d5db; border-radius: 10px;
            font-size: 14px; outline: none; font-family: inherit; background: #fff;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .manual-input:focus { border-color: #8B0000; box-shadow: 0 0 0 3px rgba(139,0,0,0.08); }
        .manual-submit {
            padding: 12px 24px; background: #8B0000; color: #fff; border: none; border-radius: 10px;
            font-size: 14px; font-weight: 700; cursor: pointer; white-space: nowrap;
            transition: background 0.2s, transform 0.1s;
        }
        .manual-submit:hover { background: #6e0000; }
        .manual-submit:active { transform: scale(0.97); }

        @media (min-width: 1024px) {
            .scan-desktop-wrap { max-width: 560px; }
        }
        @media (min-width: 768px) and (max-width: 1023px) {
            .scan-desktop-wrap { max-width: 440px; }
        }

        /* Mobile */
        .scan-camera { width: 100%; background: #000; border-radius: 10px; overflow: hidden; }
        .scan-container .manual-input-wrap {
            margin: 0; border-radius: 0; border: none; border-top: 1px solid #e5e7eb;
            background: #f9fafb; padding: 12px 14px;
        }
        .scan-container .manual-label { font-size: 12px; margin-bottom: 6px; }
        .scan-container .manual-input { font-size: 13px; padding: 9px 12px; }
        .scan-container .manual-submit { font-size: 12px; padding: 9px 16px; }

        @media (max-width: 359px) {
            .scan-container .manual-input-row { flex-direction: column; gap: 6px; }
            .scan-container .manual-submit { width: 100%; }
        }
        @media (max-height: 500px) and (orientation: landscape) {
            .scan-container { flex-direction: row; flex-wrap: wrap; }
            .scan-camera { flex: 1 1 50%; min-width: 200px; min-height: 150px; }
            .scan-hint-bar { flex: 1 1 100%; padding: 4px 14px; font-size: 11px; }
            .scan-container .manual-input-wrap { flex: 1 1 100%; padding: 8px 14px; }
        }
        @media (min-width: 600px) and (max-width: 767px) {
            .scan-container .manual-input-wrap { padding: 14px 16px; }
            .scan-container .manual-label { font-size: 13px; }
            .scan-container .manual-input { font-size: 14px; padding: 10px 14px; }
            .scan-container .manual-submit { font-size: 13px; padding: 10px 18px; }
        }
    </style>
</head>
<body>

    {{-- ===== DESKTOP HEADER ===== --}}
    <header class="desktop-header">
        <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo"></div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <div class="univ-tag">The National Engineering University</div>
            <p>Logging Automation for Gate-entry Data Acquisition System | Guard Panel</p>
        </div>
        <div class="header-right">
            <div class="datetime">
                <span id="deskDate"></span><br><span id="deskTime"></span>
            </div>
            <div class="user-info">
                <div class="user-avatar"><i class="fa-solid fa-circle-user"></i></div>
                <div>Hello<br><strong>Guard!</strong></div>
            </div>
            <form method="POST" action="{{ route('guard.logout') }}" class="form-inline">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </header>

    {{-- ===== DESKTOP LAYOUT ===== --}}
    <div class="desktop-layout">
        <aside class="desktop-sidebar">
            <div class="sidebar-top">
                <div class="sidebar-group-label">Management</div>
                <ul>
                    <li><a href="{{ route('guard.records') }}"><i class="fa-solid fa-folder"></i><span>Manage Records</span></a></li>
                    <li class="active"><a href="{{ route('guard.scan_qr') }}"><i class="fa-solid fa-qrcode"></i><span>Scan QR Code</span></a></li>
                    <li><a href="{{ route('guard.frames') }}"><i class="fa-solid fa-camera"></i><span>Captured Frames</span></a></li>
                </ul>
            </div>
        </aside>

        <main class="main-content">
            <div class="records-panel">
                <h2 class="page-title">Scan QR Code</h2>

                @if(session('error'))
                    <div class="alert-error">{{ session('error') }}</div>
                @endif
                @if(session('success'))
                    <div class="alert-success">{{ session('success') }}</div>
                @endif

                <div class="scan-desktop-wrap">
                    <div class="scan-box" id="deskScannerBox">
                        <div class="scan-loading" id="deskLoading"><i class="fa-solid fa-video"></i> Starting camera...</div>
                        <div class="scan-error-msg" id="deskError"><i class="fa-solid fa-video-slash"></i><span id="deskErrorText"></span></div>
                    </div>

                    <div class="manual-input-wrap">
                        <label class="manual-label">Or enter SR Code manually:</label>
                        <div class="manual-input-row">
                            <input type="text" id="manualQrInput" class="manual-input" placeholder="Enter SR Code (e.g. 23-64458)...">
                            <button type="button" class="manual-submit" onclick="submitManualQr('manualQrInput')">Log Entry</button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    {{-- ===== MOBILE HEADER ===== --}}
    <header class="guard-header">
        <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU"></div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <div class="univ-tag">The National Engineering University</div>
            <p>Logging Automation for Gate-entry Data Acquisition System | Guard Panel</p>
        </div>
        <div class="header-right">
            <div class="greeting">Hello<strong> Guard!</strong><div class="datetime-stamp" id="mobDtStamp"></div></div>
            <form method="POST" action="{{ route('guard.logout') }}" class="form-inline">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </header>

    {{-- ===== MOBILE CONTENT ===== --}}
    <main class="guard-content">
        <div class="scan-container">
            <div class="scan-camera" id="mobScannerBox">
                <div class="scan-loading" id="mobLoading"><i class="fa-solid fa-video"></i> Starting camera...</div>
                <div class="scan-error-msg" id="mobError"><i class="fa-solid fa-video-slash"></i><span id="mobErrorText"></span></div>
            </div>
            <div class="scan-hint-bar">
                <span>Position QR code within the frame</span>
            </div>

            <div class="manual-input-wrap">
                <label class="manual-label">Or enter SR Code manually:</label>
                <div class="manual-input-row">
                    <input type="text" id="mobManualQrInput" class="manual-input" placeholder="Enter SR Code (e.g. 23-64458)...">
                    <button type="button" class="manual-submit" onclick="submitManualQr('mobManualQrInput')">Log Entry</button>
                </div>
            </div>
        </div>
    </main>

    {{-- ===== BOTTOM NAV ===== --}}
    <nav class="guard-nav">
        <a href="{{ route('guard.records') }}"><i class="fa-solid fa-folder"></i><span>Manage Records</span></a>
        <a href="{{ route('guard.scan_qr') }}" class="active"><i class="fa-solid fa-qrcode"></i><span>Scan QR Code</span></a>
        <a href="{{ route('guard.frames') }}"><i class="fa-solid fa-eye"></i><span>Captured Frames</span></a>
    </nav>

    <script>
        var scanLocked = false;
        var activeScanner = null;

        function updateClock() {
            var now = new Date();
            var opts = { weekday:'long', year:'numeric', month:'numeric', day:'numeric' };
            var d = now.toLocaleDateString('en-US', opts);
            var t = now.toLocaleTimeString('en-US');
            var el = document.getElementById('deskDate'); if (el) el.textContent = d;
            el = document.getElementById('deskTime'); if (el) el.textContent = t;
            el = document.getElementById('mobDtStamp'); if (el) el.textContent = d + ' ' + t;
        }
        updateClock();
        setInterval(updateClock, 1000);

        function onScanSuccess(decodedText) {
            if (scanLocked) return;
            scanLocked = true;
            if (activeScanner) { activeScanner.stop().catch(function(){}); }

            fetch('{{ route("guard.scan_qr.post") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'qr_code=' + encodeURIComponent(decodedText)
            }).then(function(response) {
                if (response.redirected) {
                    window.location.href = response.url;
                } else {
                    response.text().then(function(txt) {
                        alert('Scan failed: ' + txt);
                        scanLocked = false;
                    });
                }
            }).catch(function() {
                alert('Network error. Please try again.');
                scanLocked = false;
            });
        }

        function submitManualQr(inputId) {
            var input = document.getElementById(inputId);
            if (!input || !input.value.trim()) {
                alert('Please enter an SR Code.');
                return;
            }
            fetch('{{ route("guard.scan_qr.post") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'qr_code=' + encodeURIComponent('sr:' + input.value.trim())
            }).then(function(response) {
                if (response.redirected) {
                    window.location.href = response.url;
                } else {
                    response.text().then(function(txt) {
                        alert('Error: ' + txt);
                    });
                }
            }).catch(function() {
                alert('Network error. Please try again.');
            });
        }

        function getQrboxSize(boxId) {
            var box = document.getElementById(boxId);
            if (!box) return { width: 250, height: 250 };
            var w = box.offsetWidth - 20;
            if (w < 120) w = 120;
            if (w > 300) w = 300;
            return { width: w, height: w };
        }

        function stopActiveScanner() {
            if (activeScanner) {
                activeScanner.stop().catch(function(){});
                activeScanner.clear();
                activeScanner = null;
            }
        }

        function showLoading(boxId, show) {
            var el = document.getElementById(boxId);
            if (el) el.style.display = show ? 'flex' : 'none';
        }

        function showError(boxId, msg) {
            var el = document.getElementById(boxId);
            var txtEl = document.getElementById(boxId.replace('Loading','ErrorText').replace('Error','ErrorText'));
            if (!txtEl) {
                var prefix = boxId.startsWith('desk') ? 'desk' : 'mob';
                txtEl = document.getElementById(prefix + 'ErrorText');
            }
            if (el) el.style.display = 'flex';
            if (txtEl) txtEl.textContent = msg;
        }

        function initScanner() {
            stopActiveScanner();
            var isDesktop = window.innerWidth >= 768;
            var boxId = isDesktop ? 'deskScannerBox' : 'mobScannerBox';
            var otherBoxId = isDesktop ? 'mobScannerBox' : 'deskScannerBox';
            var otherBox = document.getElementById(otherBoxId);
            if (otherBox) otherBox.querySelector('video')?.remove();

            var box = document.getElementById(boxId);
            if (!box) return;
            var loadingId = isDesktop ? 'deskLoading' : 'mobLoading';
            var errorId = isDesktop ? 'deskError' : 'mobError';
            var prefix = isDesktop ? 'desk' : 'mob';

            document.getElementById(loadingId).style.display = 'flex';
            document.getElementById(errorId).style.display = 'none';

            var qrbox = getQrboxSize(boxId);
            var html5QrCode = new Html5Qrcode(boxId);
            activeScanner = html5QrCode;

            Html5Qrcode.getCameras().then(function(cameras) {
                if (!cameras || cameras.length === 0) {
                    document.getElementById(loadingId).style.display = 'none';
                    showError(errorId, 'No cameras found.');
                    return;
                }
                var cameraId = cameras[0].id;
                for (var i = 0; i < cameras.length; i++) {
                    if (/back|rear|environment/i.test(cameras[i].label)) {
                        cameraId = cameras[i].id;
                        break;
                    }
                }
                html5QrCode.start(
                    cameraId,
                    { fps: 10, qrbox: qrbox, aspectRatio: 1.0 },
                    onScanSuccess,
                    function() {}
                ).then(function() {
                    document.getElementById(loadingId).style.display = 'none';
                }).catch(function(err) {
                    document.getElementById(loadingId).style.display = 'none';
                    showError(errorId, 'Camera access denied. Please allow camera permissions.');
                });
            }).catch(function(err) {
                document.getElementById(loadingId).style.display = 'none';
                showError(errorId, 'Cannot access cameras: ' + err);
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            initScanner();
        });

        window.addEventListener('resize', function() {
            clearTimeout(window._resizeTimer);
            window._resizeTimer = setTimeout(initScanner, 400);
        });
    </script>

</body>
</html>