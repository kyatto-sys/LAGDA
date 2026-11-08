{{--
    STUDENT PAGE: My Vehicle — the details of their vehicle (plate, sticker, validity) and the last gate entry.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - My Vehicle</title>
    {{-- Font Awesome draws the small arrow in the vehicle selector. --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/my_vehicle.css', 'resources/css/sticker_box.css', 'resources/css/breadcrumb.css', 'resources/js/app.js'])
</head>
<body>

    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo"></div>
            <div class="header-text">
                <h1>Batangas State University - JPLPC Malvar</h1>
                <div class="univ-tag">The National Engineering University</div>
                <p>Logging Automation for Gate-entry Data Acquisition System | Student Panel</p>
            </div>
        </div>
        <div class="header-right">
            <div class="user-info">
                <div class="user-avatar">
                    @if(auth()->user()->photo)
                        <img src="{{ Storage::url(auth()->user()->photo) }}" alt="Photo">
                    @else
                        👤
                    @endif
                </div>
                <div class="user-name">Hello<br><strong>{{ strtok(auth()->user()->name ?? 'Student', ' ') }}!</strong></div>
            </div>
            <div class="datetime">
                <span id="date"></span>
                <span id="time"></span>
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
                    <li>{{ auth()->user()->department_full }}</li>
                    <li>BS Information Technology</li>
                    <li>{{ optional($vehicle)->vehicle_type ?? 'Vehicle Type' }}</li>
                    <li>{{ optional($vehicle)->sticker_number ?? '—' }} | {{ optional($vehicle)->plate_number ?? '—' }}</li>
                    <li class="status-badge registered">
                        APPROVED
                    </li>
                </ul>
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
                <div class="myv-qr-content" id="myvQr{{ $i }}" data-refresh style="{{ $i === 0 ? '' : 'display:none' }}">
                    <div class="qr-code-box">
                        @if($v->qr_code)
                            <img src="{{ $qrSrc }}" alt="QR Code">
                        @else
                            <div class="qr-placeholder">No QR Code yet</div>
                        @endif
                    </div>
                    <div class="qr-status {{ $v->isExpired() ? 'expired' : 'valid' }}">{{ $v->isExpired() ? 'EXPIRED' : 'VALID' }}</div>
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
            @include('partials.breadcrumb', ['items' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'My Vehicle'],
            ]])

            <!-- Page Title -->
            <h2 class="page-title">MY VEHICLE INFORMATION</h2>

            <!-- Vehicle Cards -->
            <div class="vehicle-cards">

                @php
                    $v1 = $vehicles[0] ?? null;
                    $v2 = $vehicles[1] ?? null;
                @endphp

                {{-- Vehicle 1 --}}
                @if($v1)
                <div class="vehicle-card">
                    <div class="vc-top-row">
                        <div class="vc-top-left">
                            <div class="vc-sticker-label">STICKER NUMBER</div>
                            <div class="vc-sticker">{{ $v1->sticker_number ?? '—' }}</div>
                        </div>
                        <div class="vc-top-right">
                            <span class="status-badge {{ $v1->effective_status === 'approved' ? 'registered' : ($v1->effective_status === 'expired' ? 'expired' : 'pending') }}">{{ $v1->effective_status === 'expired' ? 'EXPIRED' : strtoupper($v1->status ?? 'UNREGISTERED') }}</span>
                        </div>
                    </div>
                    <div class="vc-divider"></div>
                    <div class="vc-body">
                        <div class="vc-row"><span class="vc-label">Type:</span> {{ $v1->vehicle_type ?? '—' }}</div>
                        <div class="vc-row"><span class="vc-label">Model:</span> {{ $v1->model ?? '—' }}</div>
                        <div class="vc-row"><span class="vc-label">Color:</span> {{ $v1->color ?? '—' }}</div>
                        <div class="vc-row"><span class="vc-label">Plate Number:</span> {{ $v1->plate_number ?? '—' }}</div>
                    </div>
                    <div class="vc-divider"></div>
                    <div class="vc-footer">
                        <div class="vc-row vc-date">Date Registered: {{ optional($v1->created_at)->format('F d, Y') ?? '—' }}</div>
                        <div class="vc-row">Valid Until: {{ optional($v1->valid_until)->format('F d, Y') ?? '—' }}</div>

                    </div>
                </div>
                @else
                <div class="vehicle-card vehicle-card--empty">
                    <div class="vc-empty-label">No Vehicle Registered</div>
                </div>
                @endif

                {{-- Vehicle 2 --}}
                @if($v2)
                <div class="vehicle-card">
                    <div class="vc-top-row">
                        <div class="vc-top-left">
                            <div class="vc-sticker-label">STICKER NUMBER</div>
                            <div class="vc-sticker">{{ $v2->sticker_number ?? '—' }}</div>
                        </div>
                        <div class="vc-top-right">
                            <span class="status-badge {{ $v2->effective_status === 'approved' ? 'registered' : ($v2->effective_status === 'expired' ? 'expired' : 'pending') }}">{{ $v2->effective_status === 'expired' ? 'EXPIRED' : strtoupper($v2->status ?? 'UNREGISTERED') }}</span>
                        </div>
                    </div>
                    <div class="vc-divider"></div>
                    <div class="vc-body">
                        <div class="vc-row"><span class="vc-label">Type:</span> {{ $v2->vehicle_type ?? '—' }}</div>
                        <div class="vc-row"><span class="vc-label">Model:</span> {{ $v2->model ?? '—' }}</div>
                        <div class="vc-row"><span class="vc-label">Color:</span> {{ $v2->color ?? '—' }}</div>
                        <div class="vc-row"><span class="vc-label">Plate Number:</span> {{ $v2->plate_number ?? '—' }}</div>
                    </div>
                    <div class="vc-divider"></div>
                    <div class="vc-footer">
                        <div class="vc-row vc-date">Date Registered: {{ optional($v2->created_at)->format('F d, Y') ?? '—' }}</div>
                        <div class="vc-row">Valid Until: {{ optional($v2->valid_until)->format('F d, Y') ?? '—' }}</div>
                    </div>
                </div>
                @elseif(count($vehicles) < 2)
                <a href="{{ route('vehicle.additional') }}" class="vehicle-card vehicle-card--add">
                    <div class="vc-add-icon"></div>
                    <div class="vc-add-label">Add Vehicle</div>
                </a>
                @endif

            </div>

            <!-- Vehicle count -->
            <div class="vehicle-count">
                You have registered {{ count($vehicles ?? []) }} of 2 vehicles
            </div>

        </div>

        <!-- Right Sidebar -->
        <div class="right-col">

            @include('partials.sticker_box', [
                'sticker'   => optional($vehicle)->sticker_number ?? auth()->user()->sr_code ?? '—',
                'codingDay' => \App\Helpers\CodingDay::forSticker(optional($vehicle)->sticker_number ?? ''),
            ])

            <!-- Registration Validity — its own ids, so switching vehicles
                 can rewrite it. (The old JS hunted for ".info-box:first-child",
                 which matches nothing here: the sticker box is this column's
                 first child, so the box went on showing VEHICLE 1's status
                 and validity no matter which vehicle was picked.) -->
            <div class="info-box" id="regValidityBox">
                <div class="info-box-title">Registration Validity</div>
                <div class="info-row">
                    Status: <span id="regValidityStatus" class="{{ optional($vehicle)->effective_status === 'approved' ? 'text-green' : 'text-red' }}">
                        @if(optional($vehicle)->effective_status === 'expired') EXPIRED @elseif(optional($vehicle)->effective_status === 'approved') Registered @else Unregistered @endif
                    </span>
                </div>
                <div class="info-row" id="regValidUntil">
                    Valid Until: {{ optional(optional($vehicle)->valid_until)->format('F d, Y') ?? '—' }}
                </div>
            </div>

            <div class="info-box">
                <div class="info-box-title">Last Entry</div>
                @if($lastEntry ?? null)
                    <div class="last-entry-day" id="lastEntryDay">
                        {{ \Carbon\Carbon::parse($lastEntry->scanned_at)->isToday() ? 'Today' : \Carbon\Carbon::parse($lastEntry->scanned_at)->format('F d, Y') }}
                    </div>
                    <div class="last-entry-time text-red" id="lastEntryTime">
                        {{ \Carbon\Carbon::parse($lastEntry->scanned_at)->format('F d, Y | h:i:s A') }}
                    </div>
                @else
                    <div class="last-entry-day" id="lastEntryDay">No entries yet.</div>
                    <div class="last-entry-time text-red" id="lastEntryTime" style="display:none"></div>
                @endif
            </div>

        </div>

    </div>

    @php
        // Each vehicle carries its OWN last entry, so switching vehicles can
        // rewrite the Last Entry box without a reload.
        $myvVehiclesJson = $vehicles->map(function ($v) use ($lastEntries) {
            $le = $lastEntries[$v->sticker_number] ?? null;
            $at = $le ? \Carbon\Carbon::parse($le->scanned_at) : null;

            return [
                'sticker' => $v->sticker_number ?? '—',
                'plate' => $v->plate_number ?? '—',
                'type' => $v->vehicle_type ?? '—',
                'status' => $v->status ?? 'unregistered',
                'effective_status' => $v->effective_status,
                'valid' => $v->valid_until ? $v->valid_until->format('F d, Y') : '—',
                'lastEntry' => $at ? [
                    'day' => $at->isToday() ? 'Today' : $at->format('F d, Y'),
                    'time' => $at->format('F d, Y | h:i:s A'),
                ] : null,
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
        var v = myvVehicles[index];
        document.getElementById('vsSelected_myv').textContent = 'Vehicle ' + (index + 1);
        document.querySelectorAll('#vsDropdown_myv .vs-option').forEach(function(el, i) {
            el.classList.toggle('vs-active', i === index);
        });
        closeVehicleDropdown('myv');
        document.querySelectorAll('.myv-qr-content').forEach(function(el, i) {
            el.style.display = i === index ? '' : 'none';
        });
        document.querySelector('.sr-code-box .sr-code').textContent = v.sticker;

        // THE LAST ENTRY FOLLOWS THE VEHICLE. A vehicle with no entry of its
        // own says so, rather than keeping the previous vehicle's log.
        var le = v.lastEntry;
        var leDay = document.getElementById('lastEntryDay');
        var leTime = document.getElementById('lastEntryTime');
        if (leDay) leDay.textContent = le ? le.day : 'No entries yet.';
        if (leTime) {
            leTime.textContent = le ? le.time : '';
            leTime.style.display = le ? '' : 'none';
        }

        var codingDayEl = document.querySelector('.sr-code-box .coding-day');
        if (codingDayEl) {
            var digits = v.sticker.replace(/[^0-9]/g, '');
            if (digits === '') {
                codingDayEl.textContent = 'None';
            } else {
                var lastDigit = digits.slice(-1);
                var codingMap = { '0,9': 'Monday', '7,8': 'Tuesday', '5,6': 'Wednesday', '3,4': 'Thursday', '1,2': 'Friday' };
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
        }
        var infoItems = document.querySelectorAll('.hero-left .student-info ul li');
        if (infoItems.length >= 4) {
            infoItems[2].innerHTML = v.type;
            infoItems[3].innerHTML = v.sticker + ' | ' + v.plate;
        }
        var badge = document.querySelector('.hero-left .status-badge');
        if (badge) {
            badge.textContent = 'APPROVED';
            badge.className = 'status-badge registered';
        }
        // THE VALIDITY FOLLOWS THE VEHICLE TOO — by id. The old selectors
        // looked for ".info-box:first-child", which never matches inside this
        // column (the sticker box is the first child), so the box went on
        // showing vehicle 1's status and validity for every vehicle — an
        // expired vehicle still read "Registered" with its sibling's date.
        var statusEl = document.getElementById('regValidityStatus');
        if (statusEl) {
            statusEl.textContent = v.effective_status === 'approved' ? 'Registered' : (v.effective_status === 'expired' ? 'EXPIRED' : 'Unregistered');
            statusEl.className = v.effective_status === 'approved' ? 'text-green' : 'text-red';
        }
        var validEl = document.getElementById('regValidUntil');
        if (validEl) validEl.textContent = 'Valid Until: ' + v.valid;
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

{{-- The chosen vehicle follows the student between pages. --}}
@include('partials.vehicle_selection', ['list' => 'myvVehicles', 'select' => 'selectVehicle'])

@include('partials.live_refresh')
</body>
</html>