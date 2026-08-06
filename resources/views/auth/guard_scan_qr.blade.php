{{--
    PAGE NG GUARD (Ang pinaka-ginagamit): Ang QR SCANNER — dito sinusukat ng guard ang QR ng estudyante/guest; may video preview at lumalabas ang pangalan/sticker validity pagkatapos mag-scan.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Scan QR Code</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    @vite(['resources/css/header_sidebar.css'])
    @vite(['resources/css/admin_main.css'])
    @vite(['resources/css/guard_responsive.css'])
</head>
<body>

    {{-- ===== MOBILE HEADER ===== --}}
    <div class="header guard-mobile-header">
        <div class="header-left">
            <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU"></div>
            <div class="header-text">
                <h1>Batangas State University</h1>
                <div class="univ-tag">The National Engineering University</div>
            </div>
        </div>
        <div class="header-right">
            <form method="POST" action="{{ route('guard.logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>

    {{-- ===== HEADER ===== --}}
    <div class="header">
        <div class="header-left">
            <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo"></div>
            <div class="header-text">
                <h1>Batangas State University</h1>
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
                <span id="date"></span><br><span id="time"></span>
            </div>
            <form method="POST" action="{{ route('guard.logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>

    {{-- ===== LAYOUT ===== --}}
    <div class="layout">
        @include('partials.guard_sidebar')

        <main class="main-content">
            <div class="records-panel">
                <h2 class="page-title">Scan QR Code</h2>
                @if(session('error'))
                    <div class="alert-error">{{ session('error') }}</div>
                @endif
                @if(session('success'))
                    <div class="alert-success">{{ session('success') }}</div>
                @endif

                <div class="scan-wrap">
                    <div class="scan-box" id="scannerBox">
                        <div class="scan-loading" id="scanLoading"><i class="fa-solid fa-video"></i> Starting camera...</div>
                        <div class="scan-error-msg" id="scanError"><i class="fa-solid fa-video-slash"></i><span id="scanErrorText"></span></div>
                    </div>
                    <div class="scan-hint-bar">
                        <span>Position QR code within the frame</span>
                    </div>
                    <div class="manual-input-wrap">
                        <label class="manual-label">Or enter Sticker Number manually:</label>
                        <div class="manual-input-row">
                            <input type="text" id="manualQrInput" class="manual-input" placeholder="Enter Sticker Number (e.g. S26-001)...">
                            <button type="button" class="manual-submit" onclick="submitManualQr()">Log Entry</button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    {{-- ===== BOTTOM NAV ===== --}}
    <nav class="guard-nav">
        <a href="{{ route('guard.records') }}"><i class="fa-solid fa-folder"></i><span>Manage Records</span></a>
        <a href="{{ route('guard.scan_qr') }}" class="active"><i class="fa-solid fa-qrcode"></i><span>Scan QR Code</span></a>
        <a href="{{ route('guard.frames') }}"><i class="fa-solid fa-eye"></i><span>Captured Frames</span></a>
    </nav>

    <script>
        var scanLocked = false;
        var activeScanner = null;

        function postScan(qrCode) {
            if (scanLocked) return;
            scanLocked = true;
            if (activeScanner) {
                try { activeScanner.stop().catch(function(){}); } catch(e) {}
                activeScanner = null;
            }

            function send() {
                fetch('{{ route("guard.scan_qr.post") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-CSRF-TOKEN': window.LAGDA_CSRF,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: 'qr_code=' + encodeURIComponent(qrCode)
                }).then(function(response) {
                    if (response.redirected) {
                        window.location.href = response.url;
                    } else if (response.status === 419) {
                        window.location.reload();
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

            // Fetch a fresh CSRF token to avoid stale-token (419) mismatches.
            fetch('{{ route("guard.scan_qr.token") }}')
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    window.LAGDA_CSRF = data.token;
                    send();
                })
                .catch(function() {
                    window.LAGDA_CSRF = '{{ csrf_token() }}';
                    send();
                });
        }

        function onScanSuccess(decodedText) {
            postScan(decodedText);
        }

        function submitManualQr() {
            var input = document.getElementById('manualQrInput');
            if (!input || !input.value.trim()) {
                alert('Please enter a Sticker Number.');
                return;
            }
            postScan(input.value.trim());
        }

        function fixCameraVideo() {
            var box = document.getElementById('scannerBox');
            if (!box) return;
            var all = box.querySelectorAll('*');
            for (var i = 0; i < all.length; i++) {
                var el = all[i];
                el.style.setProperty('width', '100%', 'important');
                el.style.setProperty('height', '100%', 'important');
                el.style.setProperty('max-height', '100%', 'important');
                el.style.setProperty('overflow', 'hidden', 'important');
                if (el.tagName === 'VIDEO') {
                    el.style.setProperty('object-fit', 'cover', 'important');
                    el.style.setProperty('display', 'block', 'important');
                }
                if (el.tagName === 'DIV' && el !== box) {
                    el.style.setProperty('position', 'absolute', 'important');
                    el.style.setProperty('inset', '0', 'important');
                }
            }
        }

        function getQrboxSize() {
            var box = document.getElementById('scannerBox');
            if (!box) return { width: 250, height: 250 };
            var w = box.offsetWidth - 20;
            if (w < 120) w = 120;
            if (w > 300) w = 300;
            return { width: w, height: w };
        }

        function stopActiveScanner() {
            if (activeScanner) {
                try { activeScanner.stop().catch(function(){}); } catch(e) {}
                activeScanner = null;
            }
        }

        function initScanner() {
            stopActiveScanner();

            var box = document.getElementById('scannerBox');
            if (!box) return;
            var loading = document.getElementById('scanLoading');
            var error = document.getElementById('scanError');
            var errorText = document.getElementById('scanErrorText');

            fixCameraVideo();

            loading.style.display = 'flex';
            error.style.display = 'none';

            if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1' && !/^192\.168\./.test(location.hostname) && !/^10\./.test(location.hostname) && location.hostname !== '0.0.0.0') {
                loading.style.display = 'none';
                error.style.display = 'flex';
                errorText.innerHTML = '<i class="fa-solid fa-lock" style="font-size:28px;margin-bottom:4px"></i>' +
                    'Camera requires HTTPS.<br><span style="font-size:11px;color:#999;margin-top:6px;display:block">Use the manual sticker input below.</span>';
                return;
            }

            var qrbox = getQrboxSize();
            var html5QrCode = new Html5Qrcode('scannerBox');
            activeScanner = html5QrCode;

            Html5Qrcode.getCameras().then(function(cameras) {
                if (!cameras || cameras.length === 0) {
                    loading.style.display = 'none';
                    error.style.display = 'flex';
                    errorText.textContent = 'No cameras found.';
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
                    loading.style.display = 'none';
                    fixCameraVideo();
                }).catch(function(err) {
                    loading.style.display = 'none';
                    error.style.display = 'flex';
                    errorText.textContent = 'Camera access denied. Please allow camera permissions.';
                });
            }).catch(function(err) {
                loading.style.display = 'none';
                error.style.display = 'flex';
                errorText.innerHTML = '<i class="fa-solid fa-video-slash" style="font-size:28px;margin-bottom:4px"></i>' +
                    'Cannot access camera.<br><span style="font-size:11px;color:#999;margin-top:6px;display:block">Use the manual sticker input below.</span>';
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            initScanner();
        });

        window.addEventListener('resize', function() {
            clearTimeout(window._resizeTimer);
            window._resizeTimer = setTimeout(initScanner, 400);
        });

        function updateDateTime() {
            const now = new Date();
            document.getElementById('date').textContent = now.toLocaleDateString('en-US', { weekday:'long', year:'numeric', month:'numeric', day:'numeric' });
            document.getElementById('time').textContent = now.toLocaleTimeString('en-US');
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);
    </script>

</body>
</html>
