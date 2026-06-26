<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Student Dashboard</title>
    @vite(['resources/css/student_dashboard.css', 'resources/js/app.js'])
</head>
<body>

   
    
    <!-- Header -->
    <div class="header">
        <div class="logo">
            <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
        </div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <p>Logging Automation for Gate-entry Data Acquisition System | Student Panel</p>
        </div>
        
        <div class="header-right">
            <div class="datetime">
                <span id="date"></span><br>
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

    <!-- Content Row -->
    <div class="content-row">

        <!-- Left Column -->
        <div class="left-col">

            <!-- Action Cards -->
            <div class="action-cards">
                <a href="{{ route('qr.generate') }}" class="action-card">
                    <div class="card-icon"><img src="{{ asset('images/qr-code.png') }}" alt="QR"></div>
                    <span>Generate QR Code</span>
                </a>
                <a href="{{ route('renewal.create') }}" class="action-card">
                    <div class="card-icon renewal-icon">&#8635;</div>
                    <span>Renewal</span>
                </a>
                <a href="{{ route('vehicle.show') }}" class="action-card">
                    <div class="card-icon"><img src="{{ asset('images/vehicle.png') }}" alt="Vehicle"></div>
                    <span>My Vehicle</span>
                </a>
            </div>

            <!-- Entry Logs Table -->
            <div class="logs-section">
                <div class="logs-header">RECENT ENTRY LOGS</div>
                <table class="logs-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Vehicle</th>
                            <th>Sticker No.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($entryLogs ?? [] as $log)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($log->scanned_at)->format('F d, Y') }}</td>
                            <td>{{ \Carbon\Carbon::parse($log->scanned_at)->format('h:i A') }}</td>
                            <td>{{ $log->vehicle->vehicle_type ?? '—' }}</td>
                            <td>{{ $log->vehicle->sticker_number ?? '—' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="no-logs">No entry logs yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>

        <!-- Right Column -->
        <div class="right-col">

            <!-- SR Code -->
            <div class="sr-code-box">
                <div class="sr-code">{{ auth()->user()->sr_code ?? '00-000' }}</div>
                <div class="coding-day">Coding: {{ now()->format('l') }}</div>
            </div>

            <!-- Registration Validity -->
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

            <!-- Last Entry -->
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