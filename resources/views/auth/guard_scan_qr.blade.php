<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>LAGDA - Scan QR Code</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    @vite(['resources/css/guard_responsive.css'])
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
                <div id="scanSlot"></div>
            </div>
        </main>
    </div>

    {{-- ===== MOBILE CONTENT ===== --}}
    <main class="guard-content">
        <div class="scan-container" id="scanSlotMobile"></div>
    </main>

    {{-- ===== BOTTOM NAV ===== --}}
    <nav class="guard-nav">
        <a href="{{ route('guard.records') }}"><i class="fa-solid fa-folder"></i><span>Manage Records</span></a>
        <a href="{{ route('guard.scan_qr') }}" class="active"><i class="fa-solid fa-qrcode"></i><span>Scan QR Code</span></a>
        <a href="{{ route('guard.frames') }}"><i class="fa-solid fa-eye"></i><span>Captured Frames</span></a>
    </nav>

    {{-- ===== SINGLE SCANNER CONTENT (moved between layouts) ===== --}}
    <template id="scanContentTmpl">
        <div class="scan-wrap">
            <div class="scan-box" id="scannerBox">
                <div class="scan-loading" id="scanLoading"><i class="fa-solid fa-video"></i> Starting camera...</div>
                <div class="scan-error-msg" id="scanError"><i class="fa-solid fa-video-slash"></i><span id="scanErrorText"></span></div>
            </div>
            <div class="scan-hint-bar">
                <span>Position QR code within the frame</span>
            </div>
            <div class="manual-input-wrap">
                <label class="manual-label">Or enter SR Code manually:</label>
                <div class="manual-input-row">
                    <input type="text" id="manualQrInput" class="manual-input" placeholder="Enter SR Code (e.g. 23-64458)...">
                    <button type="button" class="manual-submit" onclick="submitManualQr()">Log Entry</button>
                </div>
            </div>
        </div>
    </template>

    <script>
        var scanLocked = false;
        var activeScanner = null;

        function moveScanContent() {
            var isDesktop = window.innerWidth >= 768;
            var tmpl = document.getElementById('scanContentTmpl');
            var target = isDesktop ? document.getElementById('scanSlot') : document.getElementById('scanSlotMobile');
            if (!tmpl || !target) return;

            var existing = document.querySelector('.scan-wrap');
            if (existing) existing.remove();

            var frag = tmpl.content.cloneNode(true);
            target.appendChild(frag);
        }

        function updateClock() {
            var now = new Date();
            var opts = { weekday:'long', year:'numeric', month:'numeric', day:'numeric' };
            var d = now.toLocaleDateString('en-US', opts);
            var t = now.toLocaleTimeString('en-US');
            var el = document.getElementById('deskDate'); if (el) el.textContent = d;
            el = document.getElementById('deskTime'); if (el) el.textContent = t;
            el = document.getElementById('mobDtStamp'); if (el) el.textContent = d + ' ' + t;
        }

        function postScan(qrCode) {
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
                body: 'qr_code=' + encodeURIComponent(qrCode)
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

        function onScanSuccess(decodedText) {
            postScan(decodedText);
        }

        function submitManualQr() {
            var input = document.getElementById('manualQrInput');
            if (!input || !input.value.trim()) {
                alert('Please enter an SR Code.');
                return;
            }
            postScan('sr:' + input.value.trim());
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
                activeScanner.stop().catch(function(){});
                activeScanner.clear();
                activeScanner = null;
            }
        }

        function initScanner() {
            stopActiveScanner();
            moveScanContent();

            var box = document.getElementById('scannerBox');
            if (!box) return;
            var loading = document.getElementById('scanLoading');
            var error = document.getElementById('scanError');
            var errorText = document.getElementById('scanErrorText');

            loading.style.display = 'flex';
            error.style.display = 'none';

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
                }).catch(function(err) {
                    loading.style.display = 'none';
                    error.style.display = 'flex';
                    errorText.textContent = 'Camera access denied. Please allow camera permissions.';
                });
            }).catch(function(err) {
                loading.style.display = 'none';
                error.style.display = 'flex';
                errorText.textContent = 'Cannot access cameras: ' + err;
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            updateClock();
            setInterval(updateClock, 1000);
            initScanner();
        });

        window.addEventListener('resize', function() {
            clearTimeout(window._resizeTimer);
            window._resizeTimer = setTimeout(initScanner, 400);
        });
    </script>

</body>
</html>
