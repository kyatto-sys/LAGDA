<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - My Vehicle</title>
    @vite(['resources/css/my_vehicle.css', 'resources/js/app.js'])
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

    @include('partials.inactivity_warning')

    @if(session('success'))
        <div class="alert-success" style="background: #d4edda; color: #155724; padding: 12px 24px; margin: 8px 24px; border-radius: 6px; font-size: 14px;">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert-error" style="background: #f8d7da; color: #721c24; padding: 12px 24px; margin: 8px 24px; border-radius: 6px; font-size: 14px;">{{ session('error') }}</div>
    @endif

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
                <div class="vehicle-selector" id="vehicleSelector_myv">
                    <button type="button" class="vs-trigger" onclick="toggleVehicleDropdown('myv')">
                        <span id="vsSelected_myv">Vehicle 1</span>
                        <i class="fa-solid fa-chevron-down dropdown-arrow"></i>
                    </button>
                    <div class="vs-dropdown" id="vsDropdown_myv">
                        @foreach($vehicles as $i => $v)
                            <div class="vs-option {{ $i === 0 ? 'vs-active' : '' }}" data-index="{{ $i }}" onclick="selectVehicle({{ $i }}); closeVehicleDropdown('myv');">
                                Vehicle {{ $i + 1 }}
                            </div>
                        @endforeach
                    </div>
                </div>
                @foreach($vehicles as $i => $v)
                @php $qrSrc = $v->qr_code ? 'data:image/svg+xml;base64,' . base64_encode($v->qr_code) : ''; @endphp
                <div class="myv-qr-content" id="myvQr{{ $i }}" style="{{ $i === 0 ? '' : 'display:none' }}">
                    <div class="qr-code-box">
                        @if($v->qr_code)
                            <img src="{{ $qrSrc }}" alt="QR Code">
                        @else
                            <div class="qr-placeholder">No QR Code yet</div>
                        @endif
                    </div>
                    <div class="qr-status valid">VALID</div>
                    <div class="qr-expiry">Expiration: {{ optional($v->valid_until)->format('F d, Y') ?? '—' }}</div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="content-row">

        <!-- Left Column -->
        <div class="left-col">

            <!-- Breadcrumb -->
            <nav class="breadcrumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span class="breadcrumb-sep">›</span>
                <span class="breadcrumb-current">My Vehicle</span>
            </nav>

            <!-- Page Title -->
            <h2 class="page-title">MY VEHICLE INFORMATION</h2>

            <!-- Vehicle Cards -->
            <div class="vehicle-cards">

                {{-- Loop through vehicles, or show placeholders --}}
                @forelse($vehicles ?? [] as $v)
                <div class="vehicle-card">
                    <div class="vc-sticker">{{ $v->sticker_number ?? '—' }}</div>
                    <div class="vc-divider"></div>
                    <div class="vc-row">{{ $v->vehicle_type ?? '—' }}</div>
                    <div class="vc-row">{{ $v->model ?? '—' }}</div>
                    <div class="vc-row">Color {{ $v->color ?? '—' }}</div>
                    <div class="vc-row">{{ $v->plate_number ?? '—' }}</div>
                    <div class="vc-spacer"></div>
                    <div class="vc-row vc-date">Date Registered: {{ optional($v->created_at)->format('F d, Y') ?? '—' }}</div>
                    <div class="vc-row">
                        Status: <span class="{{ $v->status === 'approved' ? 'text-green' : 'text-orange' }}">
                            {{ ucfirst($v->status ?? 'Pending') }}
                        </span>
                    </div>
                    <div class="vc-row">Valid Until: {{ optional($v->valid_until)->format('F d, Y') ?? '—' }}</div>
                </div>
                @empty
                {{-- Placeholder cards when no real data yet --}}
                <div class="vehicle-card">
                    <div class="vc-sticker">04321M</div>
                    <div class="vc-divider"></div>
                    <div class="vc-row">Motorcycle</div>
                    <div class="vc-row">Suzuki Raider</div>
                    <div class="vc-row">Color Red</div>
                    <div class="vc-row">25-123</div>
                    <div class="vc-spacer"></div>
                    <div class="vc-row vc-date">Date Registered: April 01, 2025</div>
                    <div class="vc-row">Status: <span class="text-green">Registered</span></div>
                    <div class="vc-row">Valid Until: April 01, 2026</div>
                </div>
                <div class="vehicle-card">
                    <div class="vc-sticker">ABC-1234</div>
                    <div class="vc-divider"></div>
                    <div class="vc-row">Car</div>
                    <div class="vc-row">Honda Civic</div>
                    <div class="vc-row">Color Red</div>
                    <div class="vc-row">26-456</div>
                    <div class="vc-spacer"></div>
                    <div class="vc-row vc-date">Date Registered: March 10, 2026</div>
                    <div class="vc-row">Status: <span class="text-green">Registered</span></div>
                    <div class="vc-row">Valid Until: March 10, 2027</div>
                </div>
                @endforelse

            </div>

            <!-- Vehicle count -->
            <div class="vehicle-count">
                You have registered {{ count($vehicles ?? []) ?: 2 }} of 2 vehicles
            </div>

            @if(count($vehicles ?? []) < 2)
            <div style="text-align: center; margin-top: 20px;">
                <a href="{{ route('vehicle.additional') }}" class="btn-add-vehicle">
                    <i class="fa-solid fa-plus"></i> Apply for Additional Vehicle
                </a>
            </div>
            @endif

        </div>

        <!-- Right Sidebar -->
        <div class="right-col">

            <div class="sr-code-box">
                <div class="sr-code">{{ optional($vehicle)->sticker_number ?? auth()->user()->sr_code ?? '—' }}</div>
                <div class="coding-day">{{ \App\Helpers\CodingDay::forSticker(optional($vehicle)->sticker_number ?? '') }}</div>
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

    @php
        $myvVehiclesJson = $vehicles->map(function ($v) {
            return [
                'sticker' => $v->sticker_number ?? '—',
                'plate' => $v->plate_number ?? '—',
                'type' => $v->vehicle_type ?? '—',
                'status' => $v->status ?? 'unregistered',
                'valid' => $v->valid_until ? $v->valid_until->format('F d, Y') : '—',
            ];
        });
    @endphp

<script>
    var myvVehicles = @json($myvVehiclesJson);

    function toggleVehicleDropdown(suffix) {
        document.getElementById('vsDropdown_' + suffix).classList.toggle('vs-open');
    }
    function closeVehicleDropdown(suffix) {
        document.getElementById('vsDropdown_' + suffix).classList.remove('vs-open');
    }
    document.addEventListener('click', function(e) {
        document.querySelectorAll('.vehicle-selector').forEach(function(sel) {
            if (!sel.contains(e.target)) sel.querySelector('.vs-dropdown')?.classList.remove('vs-open');
        });
    });

    function selectVehicle(index) {
        document.getElementById('vsSelected_myv').textContent = 'Vehicle ' + (index + 1);
        document.querySelectorAll('#vsDropdown_myv .vs-option').forEach(function(el, i) {
            el.classList.toggle('vs-active', i === index);
        });
        closeVehicleDropdown('myv');
        document.querySelectorAll('.myv-qr-content').forEach(function(el, i) {
            el.style.display = i === index ? '' : 'none';
        });
        document.querySelector('.sr-code-box .sr-code').textContent = v.sticker;
        var codingDayEl = document.querySelector('.sr-code-box .coding-day');
        if (codingDayEl) {
            var lastDigit = v.sticker.replace(/[^0-9]/g, '').slice(-1);
            var codingMap = { '8,7': 'Monday', '6,5': 'Tuesday', '4,3': 'Wednesday', '2,1': 'Thursday', '0,9': 'Friday' };
            var today = new Date().toLocaleDateString('en-US', { weekday: 'long' });
            if (today === 'Saturday' || today === 'Sunday') {
                codingDayEl.textContent = 'No coding on ' + today;
            } else {
                var found = false;
                for (var key in codingMap) {
                    if (key.split(',').includes(lastDigit)) {
                        codingDayEl.textContent = codingMap[key];
                        found = true; break;
                    }
                }
                if (!found) codingDayEl.textContent = today;
            }
        }
        var v = myvVehicles[index];
        var infoItems = document.querySelectorAll('.hero-left .student-info ul li');
        if (infoItems.length >= 4) {
            infoItems[2].innerHTML = '&#9658; ' + v.type;
            infoItems[3].innerHTML = '&#9658; ' + v.sticker + ' | ' + v.plate;
        }
        var badge = document.querySelector('.hero-left .status-badge');
        if (badge) {
            badge.textContent = v.status === 'approved' ? 'REGISTERED' : v.status.toUpperCase();
            badge.className = 'status-badge ' + (v.status === 'approved' ? 'registered' : 'pending');
        }
        var statusEl = document.querySelector('.right-col .info-box:first-child .info-row:first-child span');
        if (statusEl) {
            statusEl.textContent = v.status === 'approved' ? 'Registered' : 'Unregistered';
            statusEl.className = v.status === 'approved' ? 'text-green' : 'text-red';
        }
        var validEl = document.querySelector('.right-col .info-box:first-child .info-row:last-child');
        if (validEl) validEl.innerHTML = 'Valid Until: ' + v.valid;
    }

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