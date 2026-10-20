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
    <style>
        /* Inline result card — same placements as the Pi kiosk LCD. */
        .result-card { max-width: 420px; margin: 0 auto; padding: 24px 20px; background: #fff; border-radius: 12px; text-align: center; display: none; }
        .result-card.show { display: block; }
        .res-photo { width: 170px; height: 170px; object-fit: cover; border-radius: 14px; background: #f3f4f6; }
        .res-no-photo { width: 170px; height: 170px; margin: 0 auto; border-radius: 14px; background: #f3f4f6; display: none; align-items: center; justify-content: center; color: #9ca3af; font-size: 72px; }
        .res-no-photo.show { display: flex; }
        .res-name { margin-top: 12px; font-size: 24px; font-weight: 800; color: #111; text-transform: uppercase; }
        /* Neutralized: decorative maroon chip → tint with maroon text. */
        .res-dept { display: inline-block; margin-top: 6px; padding: 4px 14px; background: #f5e8e8; color: #8B0000; font-size: 14px; font-weight: 800; letter-spacing: 1px; border-radius: 8px; }
        .res-code-label { margin-top: 4px; font-size: 13px; color: #555; }
        .res-code { font-size: 52px; font-weight: 800; color: #8B0000; line-height: 1.1; }
        .res-badges { margin-top: 10px; display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        .res-badge-bad { background: #dc2626; color: #fff; font-weight: 800; letter-spacing: 1px; padding: 8px 22px; border-radius: 10px; font-size: 15px; }
        .res-badge-warn { background: #f59e0b; color: #fff; font-weight: 800; letter-spacing: 1px; padding: 8px 22px; border-radius: 10px; font-size: 15px; }
        .res-expiry { margin-top: 10px; font-size: 13px; color: #dc2626; }
        .res-msg { margin-top: 8px; font-size: 14px; color: #444; }
        .res-again { margin-top: 16px; padding: 12px 44px; font-size: 17px; font-weight: 800; letter-spacing: 1px; color: #111; background: #fff; border: 2px solid #d1d5db; border-radius: 12px; cursor: pointer; }
        .res-again:active { background: #f3f4f6; }
    </style>
</head>
<body>

    {{-- ===== MOBILE HEADER ===== --}}
    <div class="header guard-mobile-header">
        <div class="header-left">
            <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU"></div>
            <div class="header-text">
                <h1>Batangas State University - JPLPC Malvar</h1>
                <div class="univ-tag">The National Engineering University</div>
                <p>Logging Automation for Gate-entry Data Acquisition System | Guard Panel</p>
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
                <h1>Batangas State University - JPLPC Malvar</h1>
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

                <div class="scan-wrap" id="scanWrap">
                    <div class="scan-box" id="scannerBox">
                        <div id="scanViewport"></div>
                        <div class="scan-loading" id="scanLoading"><i class="fa-solid fa-video"></i> Starting camera...</div>
                        <div class="scan-error-msg" id="scanError"><i class="fa-solid fa-video-slash"></i><span id="scanErrorText"></span></div>
                    </div>
                    <div class="scan-hint-bar" id="scanHintBar">
                        <span>Position QR code within the frame</span>
                    </div>
                    <div class="manual-input-wrap" id="manualWrap">
                        <label class="manual-label">Or enter Sticker Number manually:</label>
                        <div class="manual-input-row">
                            <input type="text" id="manualQrInput" class="manual-input" placeholder="Enter Sticker Number (e.g. S26-001)...">
                            <button type="button" class="manual-submit" onclick="submitManualQr()">Log Entry</button>
                        </div>
                    </div>
                </div>

                {{-- Inline result card (replaces the old redirect to Manage Records). --}}
                <div class="result-card" id="scanResult">
                    {{-- Rapid re-entry: the gate still opens, but the guard
                         sees the same mark the records page will show,
                         right where the DENIED badge would sit — hidden
                         until a scan actually earns one. --}}
                    <div class="res-badges" id="resBadges" style="display:none"><span class="res-badge-warn" id="resFlagBadge">MULTIPLE ENTRY</span></div>
                    <img class="res-photo" id="resPhoto" alt="Student photo">
                    <div class="res-no-photo" id="resNoPhoto"><i class="fa-solid fa-circle-user"></i></div>
                    <div class="res-name" id="resName"></div>
                    <div class="res-dept" id="resDept"></div>
                    {{-- Guests' vehicle: same styling as the department line
                         (which students use in this slot) — hidden until a
                         guest scan actually has a plate to show. --}}
                    <div class="res-dept" id="resPlate" style="display:none"></div>
                    <div class="res-code-label" id="resCodeLabel">Sticker Number:</div>
                    <div class="res-code" id="resCode"></div>
                    <div class="res-expiry" id="resExpiry"></div>
                    <div><button type="button" class="res-again" onclick="scanAgain()">SCAN AGAIN</button></div>
                </div>

                <div class="result-card" id="scanDenied">
                    <div class="res-badges" style="justify-content:center"><span class="res-badge-bad">DENIED</span></div>
                    <div class="res-msg" id="deniedMsg"></div>
                    <div><button type="button" class="res-again" onclick="scanAgain()">SCAN AGAIN</button></div>
                </div>
            </div>
        </main>
    </div>

    {{-- ===== BOTTOM NAV ===== --}}
    <nav class="guard-nav">
        <a href="{{ route('guard.records') }}"><i class="fa-solid fa-folder"></i><span>Records</span></a>
        <a href="{{ route('guard.scan_qr') }}" class="active"><i class="fa-solid fa-qrcode"></i><span>Scan QR</span></a>
        <a href="{{ route('guard.frames') }}"><i class="fa-solid fa-eye"></i><span>Frames</span></a>
        <a href="{{ route('guard.password') }}"><i class="fa-solid fa-key"></i><span>Account</span></a>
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
            stopActiveScanner();

            function fail(msg) {
                showDenied(msg || 'Scan failed. Please try again.');
            }

            function send() {
                fetch('{{ route("guard.scan_qr.post") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-CSRF-TOKEN': window.LAGDA_CSRF,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: 'qr_code=' + encodeURIComponent(qrCode)
                }).then(function(response) {
                    if (response.redirected) {
                        window.location.href = response.url;
                        return;
                    }
                    response.json().then(function(data) {
                        if (data && data.status === 'GRANTED') {
                            if (data.type === 'guest') showGuest(data);
                            else showStudent(data);
                        } else if (data && data.status === 'DENIED') {
                            fail(data.message);
                        } else {
                            fail('Unexpected response. Please try again.');
                        }
                    }).catch(function() {
                        if (response.status === 419) window.location.reload();
                        else fail('Scan failed. Please try again.');
                    });
                }).catch(function() {
                    fail('Network error. Please try again.');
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

        function hideScannerShow(el) {
            document.getElementById('scanWrap').style.display = 'none';
            document.getElementById('scanResult').classList.remove('show');
            document.getElementById('scanDenied').classList.remove('show');
            el.classList.add('show');
        }

        // Student card — same placements as the kiosk LCD:
        // photo, LASTNAME FIRST M.I., sticker number, expiring line.
        function showStudent(data) {
            var photo = document.getElementById('resPhoto');
            var noPhoto = document.getElementById('resNoPhoto');
            if (data.photo) {
                photo.src = data.photo;
                photo.style.display = 'inline';
                noPhoto.classList.remove('show');
            } else {
                photo.style.display = 'none';
                noPhoto.classList.add('show');
            }
            document.getElementById('resName').textContent =
                (data.last_name + ', ' + data.first_name_mi).toUpperCase().replace(/,\s*$/, '');
            // Department abbreviation; 'N/A' when the student has not set one
            // (same fallback used when logging the entry) so the field is
            // never silently missing for the guard.
            var deptEl = document.getElementById('resDept');
            deptEl.style.display = '';
            deptEl.textContent = data.dept || 'N/A';
            // The plate line belongs to guests — keep it off the student card.
            document.getElementById('resPlate').style.display = 'none';
            document.getElementById('resCodeLabel').textContent = 'Sticker Number:';
            document.getElementById('resCode').textContent = data.sticker_number || '';
            // Rapid re-entry mark: the entry was recorded WITH the flag, so
            // the card says so here — amber badge, same place DENIED sits.
            var badges = document.getElementById('resBadges');
            if (data.flag_reason) {
                document.getElementById('resFlagBadge').textContent =
                    String(data.flag_reason).toUpperCase();
                badges.style.display = 'flex';
            } else {
                badges.style.display = 'none';
            }
            var exp = document.getElementById('resExpiry');
            if (typeof data.expiring_in_days === 'number' && data.expiring_in_days <= 30) {
                exp.textContent = 'Expiring in ' + data.expiring_in_days + ' days';
                exp.style.display = '';
            } else {
                exp.style.display = 'none';
            }
            hideScannerShow(document.getElementById('scanResult'));
        }

        // Guest card — mirrors the kiosk guest GRANTED (full_name +
        // plate_number + slot_code, no photo/sticker/coding/expiry): the
        // slot code sits in the sticker-number placement, and the vehicle's
        // plate sits under the guest's name — the guard matches it to the
        // vehicle at the gate.
        function showGuest(data) {
            document.getElementById('resPhoto').style.display = 'none';
            document.getElementById('resNoPhoto').classList.add('show');
            document.getElementById('resName').textContent = (data.full_name || 'GUEST').toUpperCase();
            document.getElementById('resDept').style.display = 'none'; // guests have no department
            var plateEl = document.getElementById('resPlate');
            if (data.plate_number) {
                plateEl.textContent = 'Plate No: ' + String(data.plate_number).toUpperCase();
                plateEl.style.display = '';
            } else {
                // Slots assigned before the plate column existed simply
                // show no plate line rather than a bare label.
                plateEl.style.display = 'none';
            }
            document.getElementById('resCodeLabel').textContent = 'Slot Code:';
            document.getElementById('resCode').textContent = data.slot_code || '';
            document.getElementById('resExpiry').style.display = 'none';
            // Guests are never flagged — keep the badge row out of their card.
            document.getElementById('resBadges').style.display = 'none';
            hideScannerShow(document.getElementById('scanResult'));
        }

        function showDenied(msg) {
            document.getElementById('deniedMsg').textContent = msg;
            hideScannerShow(document.getElementById('scanDenied'));
        }

        function scanAgain() {
            document.getElementById('scanResult').classList.remove('show');
            document.getElementById('scanDenied').classList.remove('show');
            document.getElementById('scanWrap').style.display = '';
            var input = document.getElementById('manualQrInput');
            if (input) input.value = '';
            scanLocked = false;
            initScanner();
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
