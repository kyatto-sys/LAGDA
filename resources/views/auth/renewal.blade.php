<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Registration Renewal</title>
    @vite(['resources/css/renewal.css', 'resources/js/app.js'])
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

        <!-- Left Column -->
        <div class="left-col">

            <nav class="breadcrumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span class="breadcrumb-sep">›</span>
                <span class="breadcrumb-current">Registration Renewal</span>
            </nav>

            <h2 class="page-title">REGISTRATION RENEWAL</h2>

            <!-- Vehicle Renewal Cards -->
            <div class="renewal-cards">

                @forelse($vehicles ?? [] as $index => $v)

                    @php
                        $daysLeft = $v->valid_until ? now()->diffInDays($v->valid_until, false) : null;
                        $canRenew = $daysLeft !== null && $daysLeft <= 30 && $daysLeft >= 0;
                        $expired  = $daysLeft !== null && $daysLeft < 0;
                    @endphp

                    <div class="renewal-card">
                        <div class="rc-title">VEHICLE {{ $index + 1 }}</div>

                        <div class="rc-row">
                            Status: <span class="text-green">{{ strtoupper($v->status ?? 'REGISTERED') }}</span>
                            @if($canRenew)
                                <span class="for-renewal">(For Renewal)</span>
                            @endif
                        </div>
                        <div class="rc-row">Sticker Number: {{ $v->sticker_number ?? '—' }}</div>
                        <div class="rc-row">Type: {{ $v->vehicle_type ?? '—' }}</div>
                        <div class="rc-row">Date Registered: {{ optional($v->created_at)->format('F d, Y') ?? '—' }}</div>
                        <div class="rc-row">Valid Until: {{ optional($v->valid_until)->format('F d, Y') ?? '—' }}</div>

                        <div class="rc-btn-area">
                            @if($canRenew || $expired)
                                <a href="{{ route('vehicle.renewal') }}" class="btn-renew">Renew Registration</a>
                                @if($daysLeft !== null && $daysLeft >= 0)
                                    <div class="rc-expires">Expires in {{ $daysLeft }} days</div>
                                @endif
                            @else
                                <button class="btn-not-available" disabled>Renewal Not Available Yet</button>
                            @endif
                        </div>
                    </div>

                @empty

                    {{-- Placeholder cards --}}
                    <div class="renewal-card">
                        <div class="rc-title">VEHICLE 1</div>
                        <div class="rc-row">Status: <span class="text-green">REGISTERED</span> <span class="for-renewal">(For Renewal)</span></div>
                        <div class="rc-row">Sticker Number: 25-123</div>
                        <div class="rc-row">Type: Motorcycle</div>
                        <div class="rc-row">Date Registered: April 01, 2025</div>
                        <div class="rc-row">Valid Until: April 01, 2026</div>
                        <div class="rc-btn-area">
                            <a href="{{ route('vehicle.renewal') }}" class="btn-renew">Renew Registration</a>
                            <div class="rc-expires">Expires in 12 days</div>
                        </div>
                    </div>

                    <div class="renewal-card">
                        <div class="rc-title">VEHICLE 2</div>
                        <div class="rc-row">Status: <span class="text-green">REGISTERED</span></div>
                        <div class="rc-row">Sticker Number: 26-456</div>
                        <div class="rc-row">Type: Car</div>
                        <div class="rc-row">Date Registered: March 10, 2026</div>
                        <div class="rc-row">Valid Until: March 10, 2027</div>
                        <div class="rc-btn-area">
                            <button class="btn-not-available" disabled>Renewal Not Available Yet</button>
                        </div>
                    </div>

                @endforelse

            </div>

        </div>

        <!-- Right Sidebar -->
        <div class="right-col">

            <div class="sr-code-box">
                <div class="sr-code">{{ auth()->user()->sr_code ?? '25-123' }}</div>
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
                    Valid Until: <span class="text-red">{{ optional(optional($vehicle)->valid_until)->format('F d, Y') ?? '—' }}</span>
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