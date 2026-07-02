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
        #deskScanner video, #mobScanner video { width: 100% !important; height: 100% !important; object-fit: cover !important; }
        #deskScanner, #mobScanner { width: 100%; height: 100%; }
        #deskScanner .html5-qrcode-element, #mobScanner .html5-qrcode-element { font-family: inherit !important; }
        #deskScanner .html5-qrcode-button-camera-start, #mobScanner .html5-qrcode-button-camera-start,
        #deskScanner .html5-qrcode-button-camera-stop, #mobScanner .html5-qrcode-button-camera-stop { display: none !important; }
        .scan-camera { overflow: hidden; }
    </style>
</head>
<body>

    {{-- ===== DESKTOP HEADER ===== --}}
    <header class="desktop-header">
        <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo"></div>
        <div class="header-text">
            <h1>Batangas State University</h1>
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

                @if(isset($result))
                <div class="scan-desktop-result">
                    <div class="sr-header">
                        <div class="sr-avatar"><i class="fa-solid fa-user-graduate"></i></div>
                        <div class="sr-name">{{ mb_strtoupper($result->owner_name) }}</div>
                    </div>
                    <div class="sr-badges">
                        <span class="badge-registered">REGISTERED</span>
                        <span class="badge-{{ $status === 'In' ? 'entry-in' : 'entry-out' }}">{{ $status === 'In' ? 'ENTRY' : 'EXIT' }}</span>
                        <span class="badge-coding">Coding Day: {{ \App\Helpers\CodingDay::forSticker($result->sticker_number) }}</span>
                    </div>
                    <div class="badge-expiry">
                        @if($result->valid_until && $result->sticker_validity === 'Valid')
                            Expiring in {{ (int)now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($result->valid_until)->startOfDay()) }} day(s)
                        @elseif($result->sticker_validity === 'Expired')
                            Expired
                        @else
                            N/A
                        @endif
                    </div>
                    <div class="sr-details">
                        <div class="result-detail"><span class="label">SR Code</span><span class="value">{{ $result->sr_code }}</span></div>
                        <div class="result-detail"><span class="label">Plate Number</span><span class="value">{{ $result->plate_number }}</span></div>
                        <div class="result-detail"><span class="label">Sticker Number</span><span class="value highlight">{{ $result->sticker_number }}</span></div>
                        <div class="result-detail"><span class="label">Vehicle Type</span><span class="value">{{ $result->vehicle_type }}</span></div>
                        <div class="result-detail"><span class="label">Department</span><span class="value">{{ $result->department }}</span></div>
                        <div class="result-detail"><span class="label">Sticker Validity</span><span class="value">{{ $result->sticker_validity }}</span></div>
                    </div>
                    <a href="{{ route('guard.scan_qr') }}" class="btn-scan-again">SCAN AGAIN</a>
                </div>
                @else
                <div class="scan-desktop-wrap">
                    <div class="scan-desktop-camera" id="deskScannerContainer">
                        <div id="deskScanner"></div>
                    </div>
                </div>
                @endif
            </div>
        </main>
    </div>

    {{-- ===== MOBILE HEADER ===== --}}
    <header class="guard-header">
        <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU"></div>
        <div class="header-text">
            <h1>Batangas State University</h1>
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
        @if(isset($result))
        <div class="scan-container">
            <div class="scan-result-panel">
                <div class="result-photo"><i class="fa-solid fa-user-graduate"></i></div>
                <div class="result-name">{{ mb_strtoupper($result->owner_name) }}</div>
                <div class="result-badges">
                    <span class="badge-registered">REGISTERED</span>
                    <span class="badge-{{ $status === 'In' ? 'entry-in' : 'entry-out' }}">{{ $status === 'In' ? 'ENTRY' : 'EXIT' }}</span>
                    <span class="badge-coding">Coding Day: {{ \App\Helpers\CodingDay::forSticker($result->sticker_number) }}</span>
                </div>
                <div class="badge-expiry">
                    @if($result->valid_until && $result->sticker_validity === 'Valid')
                        Expiring in {{ (int)now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($result->valid_until)->startOfDay()) }} day(s)
                    @elseif($result->sticker_validity === 'Expired')
                        Expired
                    @else
                        N/A
                    @endif
                </div>
                <div class="result-detail"><span class="label">SR Code</span><span class="value">{{ $result->sr_code }}</span></div>
                <div class="result-detail"><span class="label">Plate Number</span><span class="value">{{ $result->plate_number }}</span></div>
                <div class="result-detail"><span class="label">Sticker Number</span><span class="value highlight">{{ $result->sticker_number }}</span></div>
                <div class="result-detail"><span class="label">Vehicle Type</span><span class="value">{{ $result->vehicle_type }}</span></div>
                <div class="result-detail"><span class="label">Department</span><span class="value">{{ $result->department }}</span></div>
                <div class="result-detail"><span class="label">Sticker Validity</span><span class="value">{{ $result->sticker_validity }}</span></div>
                <a href="{{ route('guard.scan_qr') }}" class="btn-scan-again">SCAN AGAIN</a>
            </div>
        </div>
        @else
        <div class="scan-container">
            <div class="scan-camera" id="mobScannerContainer">
                <div id="mobScanner"></div>
            </div>
            <div class="scan-hint-bar">
                <span>Position QR code within the frame</span>
            </div>
        </div>
        @endif
    </main>

    {{-- ===== BOTTOM NAV ===== --}}
    <nav class="guard-nav">
        <a href="{{ route('guard.records') }}"><i class="fa-solid fa-folder"></i><span>Manage Records</span></a>
        <a href="{{ route('guard.scan_qr') }}" class="active"><i class="fa-solid fa-qrcode"></i><span>Scan QR Code</span></a>
        <a href="{{ route('guard.frames') }}"><i class="fa-solid fa-eye"></i><span>Captured Frames</span></a>
    </nav>

    <form id="qrForm" method="POST" action="{{ route('guard.scan_qr.post') }}" class="hidden-form">
        @csrf
        <input type="hidden" name="qr_code" id="qrCodeValue">
    </form>

    <script>
        function updateClock() {
            const now = new Date();
            const opts = { weekday:'long', year:'numeric', month:'numeric', day:'numeric' };
            const d = now.toLocaleDateString('en-US', opts);
            const t = now.toLocaleTimeString('en-US');
            var el = document.getElementById('deskDate'); if (el) el.textContent = d;
            el = document.getElementById('deskTime'); if (el) el.textContent = t;
            el = document.getElementById('mobDtStamp'); if (el) el.textContent = d + ' ' + t;
        }
        updateClock();
        setInterval(updateClock, 1000);

        @if(!isset($result))
        function onScanSuccess(decodedText) {
            document.getElementById('qrCodeValue').value = decodedText;
            document.getElementById('qrForm').submit();
        }

        function initScanner(elementId) {
            if (!document.getElementById(elementId)) return;
            try {
                var scanner = new Html5QrcodeScanner(elementId, {
                    fps: 10,
                    qrbox: { width: 250, height: 250 },
                    aspectRatio: 1.0,
                    showTorchButtonIfSupported: true,
                    showZoomSliderIfSupported: true,
                }, false);
                scanner.render(onScanSuccess);
            } catch (e) {
                console.log('Scanner init error:', e);
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            initScanner('deskScanner');
            initScanner('mobScanner');
        });
        @endif
    </script>

</body>
</html>
