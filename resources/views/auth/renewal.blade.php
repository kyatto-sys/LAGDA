{{--
    STUDENT PAGE: The RENEWAL form — to renew the sticker (the one inside the logged-in flow).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Registration Renewal</title>
    {{-- Font Awesome draws the small arrow in the vehicle selector. --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/renewal.css', 'resources/css/sticker_box.css', 'resources/css/breadcrumb.css', 'resources/js/app.js'])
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
                <div class="vehicle-selector" id="vehicleSelector_rnl">
                    <button type="button" class="vs-trigger" onclick="toggleVehicleDropdown('rnl')">
                        <span id="vsSelected_rnl">Vehicle 1</span>
                        <i class="fa-solid fa-chevron-down dropdown-arrow"></i>
                    </button>
                    <div class="vs-dropdown" id="vsDropdown_rnl">
                        @foreach($vehicles as $i => $v)
                            <div class="vs-option {{ $i === 0 ? 'vs-active' : '' }}" data-index="{{ $i }}" onclick="selectVehicle({{ $i }}); closeVehicleDropdown('rnl');">
                                Vehicle {{ $i + 1 }}
                            </div>
                        @endforeach
                    </div>
                </div>
                @foreach($vehicles as $i => $v)
                @php $qrSrc = $v->qr_code ? 'data:image/svg+xml;base64,' . base64_encode($v->qr_code) : ''; @endphp
                <div class="rnl-qr-content" id="rnlQr{{ $i }}" style="{{ $i === 0 ? '' : 'display:none' }}">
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

            @include('partials.breadcrumb', ['items' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Registration Renewal'],
            ]])

            <h2 class="page-title">REGISTRATION RENEWAL</h2>

            {{-- Said out loud when a filing was turned away (already pending)
                 or accepted — the cards below only show the current state. --}}
            @if(session('error') || session('success'))
                <div class="rc-flash {{ session('error') ? 'rc-flash--error' : 'rc-flash--success' }}">
                    {{ session('error') ?? session('success') }}
                </div>
            @endif

            <!-- Vehicle Renewal Cards -->
            <div class="renewal-cards">

                @forelse($vehicles ?? [] as $index => $v)

                    @php
                        $daysLeft = $v->valid_until ? now()->diffInDays($v->valid_until, false) : null;
                        $hoursLeft = $v->valid_until ? round(now()->diffInMinutes($v->valid_until, false) / 60, 2) : null;
                        $canRenew = $daysLeft !== null && $daysLeft <= 30 && $daysLeft >= 0;
                        $expired  = $daysLeft !== null && $daysLeft < 0;
                    @endphp

                    <div class="renewal-card">
                        <div class="rc-title">VEHICLE {{ $index + 1 }}</div>

                        <div class="rc-row">
                            Status: <span class="{{ $v->effective_status === 'approved' ? 'text-green' : 'text-red' }}">{{ strtoupper($v->effective_status === 'expired' ? 'EXPIRED' : ($v->status ?? 'REGISTERED')) }}</span>
                            @if($canRenew)
                                <span class="for-renewal">(For Renewal)</span>
                            @endif
                        </div>
                        <div class="rc-row">Sticker Number: {{ $v->sticker_number ?? '—' }}</div>
                        <div class="rc-row">Type: {{ $v->vehicle_type ?? '—' }}</div>
                        <div class="rc-row">Date Registered: {{ optional($v->created_at)->format('F d, Y') ?? '—' }}</div>
                        <div class="rc-row">Valid Until: {{ optional($v->valid_until)->format('F d, Y') ?? '—' }}</div>

                        <div class="rc-btn-area">
                            @if($renewalPendingByVehicle[$v->id] ?? false)
                                {{-- This vehicle's own filing is with the
                                     admin: its button stands down — a second
                                     form cannot be sent while it is pending,
                                     and only a rejection reopens the door.
                                     The sibling cards stay as they were. --}}
                                <button class="btn-submitted" disabled>Renewal Submitted — Awaiting Review</button>
                                <div class="rc-submitted-note">Your renewal is being checked by the admin. You can submit again only if it gets rejected.</div>
                            @elseif($canRenew || $expired)
                                <a href="{{ route('vehicle.renewal') . '?vehicle_id=' . $v->id }}" class="btn-renew">Renew Registration</a>
                                @if($daysLeft !== null && $daysLeft >= 0)
                                    <div class="rc-expires">Expires in {{ $hoursLeft < 24 ? number_format($hoursLeft, 2) . ' hours' : $daysLeft . ' days' }}</div>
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

            @include('partials.sticker_box', [
                'sticker'   => optional($vehicle)->sticker_number ?? auth()->user()->sr_code ?? '—',
                'codingDay' => \App\Helpers\CodingDay::forSticker(optional($vehicle)->sticker_number ?? ''),
            ])

            <!-- Registration Validity — its own ids, so switching vehicles
                 can rewrite it. (The old ".info-box:first-child" selectors
                 matched nothing here: the sticker box is this column's first
                 child, so the box went on showing VEHICLE 1 for every
                 vehicle.) -->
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
        $rnlVehiclesJson = $vehicles->map(function ($v) use ($lastEntries) {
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
    var rnlVehicles = @json($rnlVehiclesJson);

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
        document.getElementById('vsSelected_rnl').textContent = 'Vehicle ' + (index + 1);
        document.querySelectorAll('#vsDropdown_rnl .vs-option').forEach(function(el, i) {
            el.classList.toggle('vs-active', i === index);
        });
        closeVehicleDropdown('rnl');
        document.querySelectorAll('.rnl-qr-content').forEach(function(el, i) {
            el.style.display = i === index ? '' : 'none';
        });
        var v = rnlVehicles[index];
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
        // THE VALIDITY FOLLOWS THE VEHICLE TOO — by id. The old selectors
        // looked for ".info-box:first-child", which never matches inside this
        // column (the sticker box is the first child), so the box kept
        // showing vehicle 1's status and validity for every vehicle.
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
@include('partials.vehicle_selection', ['list' => 'rnlVehicles', 'select' => 'selectVehicle'])
</body>
</html>