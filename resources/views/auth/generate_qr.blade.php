<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Generate QR Code</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/generate_qr.css', 'resources/js/app.js'])
</head>
<body>

    <!-- Header -->
    <div class="header">
        <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo"></div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <p>Logging Automation for Gate-entry Data Acquisition System | Student Panel</p>
        </div>
        <div class="header-right">
            <div class="datetime">
                <span id="date"></span>
                <span id="time"></span>
            </div>
            <div class="user-info">
                <div class="user-avatar">
                    @if(auth()->user()->photo)
                        <img src="{{ Storage::url(auth()->user()->photo) }}" alt="Photo">
                    @else
                        👤
                    @endif
                </div>
                <div>Hello<br><strong>{{ auth()->user()->name ?? 'Student' }}!</strong></div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>

    <!-- Hero / Profile Section -->
    <div class="hero">
        <div class="hero-left">
            <div class="student-photo">
                @if(auth()->user()->photo)
                    <img src="{{ Storage::url(auth()->user()->photo) }}" alt="Student Photo">
                @else
                    <div class="photo-placeholder">👤</div>
                @endif
            </div>
            <div class="student-info">
                <h2>{{ strtoupper(auth()->user()->name ?? 'STUDENT NAME') }}</h2>
                <ul>
                    <li>&#9658; {{ auth()->user()->department ?? 'Department' }}</li>
                    <li>&#9658; BS Information Technology</li>
                    <li>&#9658; {{ optional($vehicle)->vehicle_type ?? 'Vehicle Type' }}</li>
                    <li>&#9658; {{ optional($vehicle)->sticker_number ?? '—' }} | {{ optional($vehicle)->plate_number ?? '—' }}</li>
                </ul>
                <span class="status-badge {{ (optional($vehicle)->status ?? '') === 'approved' ? 'registered' : 'pending' }}">
                    {{ strtoupper(optional($vehicle)->status ?? 'UNREGISTERED') }}
                </span>
            </div>
        </div>
        <div class="hero-right">
            <div class="qr-panel">
                <div class="qr-panel-title">
                    Vehicle 1: {{ optional($vehicle)->sticker_number ?? '—' }}
                    <span class="qr-dropdown">&#9660;</span>
                </div>
                <div class="qr-code-box">
                    @if($vehicle && $vehicle->qr_code)
                        <img src="{{ $vehicle->qr_code }}" alt="QR Code">
                    @else
                        <div class="qr-placeholder">No QR Code yet</div>
                    @endif
                </div>
                <div class="qr-status valid">VALID</div>
                <div class="qr-expiry">Expiration: {{ optional(optional($vehicle)->valid_until)->format('F d, Y') ?? '—' }}</div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="content-row">

        <!-- Left: QR Card -->
        <div class="left-col">

            <!-- Breadcrumb -->
            <nav class="breadcrumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span class="breadcrumb-sep">›</span>
                <span class="breadcrumb-current">Generate QR Code</span>
            </nav>

            <!-- QR Card -->
            <div class="qr-card" id="qr-card">
                <div class="qr-card-header">
                    <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo" class="uni-logo">
                    <span class="uni-name">Batangas State University</span>
                </div>

                <div class="qr-card-body">
                    @if($vehicle && $vehicle->qr_code)
                        <img src="{{ $vehicle->qr_code }}" alt="QR Code" class="qr-img">
                    @else
                        <div class="qr-img-placeholder">QR Code will appear here once generated.</div>
                    @endif
                </div>

                <div class="qr-card-footer">
                    {{ auth()->user()->sr_code ?? '00-000' }} | {{ optional($vehicle)->sticker_number ?? '—' }}
                </div>
            </div>

            <!-- Buttons -->
            <div class="qr-actions">
                <a href="{{ optional($vehicle)->qr_code ?? '#' }}" download class="btn-download">
                    <i class="fa-solid fa-download"></i> Download
                </a>
                <button onclick="window.print()" class="btn-print">
                    <i class="fa-solid fa-print"></i> Print
                </button>
            </div>

        </div>

        <!-- Right Sidebar -->
        <div class="right-col">

            <div class="sr-code-box">
                <div class="sr-code">{{ auth()->user()->sr_code ?? '00-000' }}</div>
                <div class="coding-day">Coding: {{ now()->format('l') }}</div>
            </div>

            <div class="info-box">
                <div class="info-box-title">Registration Validity</div>
                <div class="info-row">
                    Status: <span class="{{ (optional($vehicle)->status ?? '') === 'approved' ? 'text-green' : 'text-red' }}">
                        {{ (optional($vehicle)->status ?? '') === 'approved' ? 'Registered' : 'Unregistered' }}
                    </span>
                </div>
                <div class="info-row">
                    Valid Until: {{ optional(optional($vehicle)->valid_until)->format('F d, Y') ?? '—' }}
                </div>
            </div>

            <div class="info-box">
                <div class="info-box-title">Last Entry</div>
                @if($lastEntry ?? null)
                    <div class="last-entry-day">
                        {{ \Carbon\Carbon::parse($lastEntry->scanned_at)->isToday() ? 'Today' : \Carbon\Carbon::parse($lastEntry->scanned_at)->format('F d, Y') }}
                    </div>
                    <div class="last-entry-time text-red">
                        {{ \Carbon\Carbon::parse($lastEntry->scanned_at)->format('F d, Y | h:i A') }}
                    </div>
                @else
                    <div class="last-entry-day">No entries yet.</div>
                @endif
            </div>

        </div>

    </div>

<script>
    function updateClock() {
        const now = new Date();
        const dateOptions = { weekday: 'long', month: 'numeric', day: 'numeric', year: 'numeric' };
        document.getElementById('date').textContent = now.toLocaleDateString('en-US', dateOptions);
        document.getElementById('time').textContent = now.toLocaleTimeString('en-US');
    }
    updateClock();
    setInterval(updateClock, 1000);
</script>
</body>
</html>