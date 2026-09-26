{{--
    GUARD PAGE (The most used): The QR SCANNER — where the guard scans the student's/guest's QR; has video preview and shows the name/sticker validity after scanning.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Scan QR Code</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="{{ asset('js/html5-qrcode.min.js') }}"></script>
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
                        <div id="scanViewport"></div>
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
        var scannerStarting = false;

        // The html5-qrcode build exposes its classes under the
        // __Html5QrcodeLibrary__ namespace (or as a global Html5Qrcode
        // depending on the build). Resolve the constructor once.
        var Html5Qrcode = window.Html5Qrcode || (window.__Html5QrcodeLibrary__ && window.__Html5QrcodeLibrary__.Html5Qrcode);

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
                            initScanner();
                        });
                    }
                }).catch(function() {
                    alert('Network error. Please try again.');
                    scanLocked = false;
                    initScanner();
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
            var viewport = document.getElementById('scanViewport');
            if (!viewport) return;

            // The library renders its video container INSIDE #scanViewport.
            // Fill that container (and the viewport itself) so the preview
            // covers the whole scanner box.
            var targets = [viewport].concat(Array.prototype.slice.call(viewport.children));
            for (var i = 0; i < targets.length; i++) {
                var el = targets[i];
                if (el.tagName === 'DIV') {
                    el.style.setProperty('position', 'absolute', 'important');
                    el.style.setProperty('inset', '0', 'important');
                    el.style.setProperty('width', '100%', 'important');
                    el.style.setProperty('height', '100%', 'important');
                    el.style.setProperty('overflow', 'hidden', 'important');
                }
            }

            // Target video element explicitly
            var videos = viewport.getElementsByTagName('video');
            for (var j = 0; j < videos.length; j++) {
                var video = videos[j];
                video.style.setProperty('width', '100%', 'important');
                video.style.setProperty('height', '100%', 'important');
                video.style.setProperty('max-height', '100%', 'important');
                video.style.setProperty('object-fit', 'cover', 'important');
                video.style.setProperty('display', 'block', 'important');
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
            if (scannerStarting) return;
            stopActiveScanner();

            var box = document.getElementById('scannerBox');
            if (!box) return;
            var loading = document.getElementById('scanLoading');
            var error = document.getElementById('scanError');
            var errorText = document.getElementById('scanErrorText');

            fixCameraVideo();

            loading.style.display = 'flex';
            error.style.display = 'none';

            if (typeof Html5Qrcode === 'undefined' || !Html5Qrcode) {
                loading.style.display = 'none';
                error.style.display = 'flex';
                errorText.innerHTML = '<i class="fa-solid fa-video-slash" style="font-size:28px;margin-bottom:4px"></i>' +
                    'Scanner library failed to load.<br><span style="font-size:11px;color:#999;margin-top:6px;display:block">Use the manual sticker input below.</span>';
                return;
            }

            // Standard browsers treat localhost/127.0.0.1 as secure even over HTTP.
            // Other IP addresses or hostnames (like 192.168.x.x) MUST use HTTPS.
            var isLocalhost = location.hostname === 'localhost' || location.hostname === '127.0.0.1';
            var isSecure = window.isSecureContext || location.protocol === 'https:';

            if (!isSecure && !isLocalhost) {
                loading.style.display = 'none';
                error.style.display = 'flex';
                errorText.innerHTML = '<i class="fa-solid fa-lock" style="font-size:28px;margin-bottom:4px"></i>' +
                    'Camera requires HTTPS.<br><span style="font-size:11px;color:#999;margin-top:6px;display:block">Access via HTTPS or localhost to enable the camera.</span>';
                return;
            }

            var qrbox = getQrboxSize();
            var html5QrCode = new Html5Qrcode('scanViewport');
            activeScanner = html5QrCode;
            scannerStarting = true;

            function doneStarting() {
                scannerStarting = false;
                loading.style.display = 'none';
                fixCameraVideo();
            }

            // Start scanning directly using facingMode: "environment" (rear camera)
            // This is the most reliable way to prompt permissions on Safari/Chrome.
            // We omit aspectRatio constraint to avoid OverconstrainedError failures on iOS.
            html5QrCode.start(
                { facingMode: "environment" },
                { fps: 10, qrbox: qrbox },
                onScanSuccess,
                function() {}
            ).then(doneStarting).catch(function(err) {
                console.warn("Failed to start with environment camera, falling back to any camera:", err);

                // Fallback: try starting with the front/default camera
                html5QrCode.start(
                    { facingMode: "user" },
                    { fps: 10, qrbox: qrbox },
                    onScanSuccess,
                    function() {}
                ).then(doneStarting).catch(function(fallbackErr) {
                    console.error("Camera access failed entirely:", fallbackErr);
                    scannerStarting = false;
                    loading.style.display = 'none';
                    error.style.display = 'flex';
                    errorText.innerHTML = 'Camera access denied or no camera found.<br>' +
                        '<span style="font-size:11px;color:#ef4444;margin-top:6px;display:block">Please check browser permissions.</span>' +
                        '<button type="button" onclick="initScanner()" style="margin-top:12px;padding:8px 16px;background:#8B0000;color:#fff;border:none;border-radius:6px;font-size:12px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:6px;transition:background 0.2s"><i class="fa-solid fa-rotate-right"></i> Try Again</button>';
                });
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            initScanner();
        });

        window.addEventListener('resize', function() {
            if (scannerStarting || scanLocked) return;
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
