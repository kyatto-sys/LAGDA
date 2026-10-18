{{--
    STUDENT PAGE (Home): The dashboard — name, vehicle, sticker QR, last entry, and quick links (QR, renewal, additional vehicle).

    CENTRALIZED DATA: the Recent Entry Logs table reads from entry_records —
    the SAME "logged entry records" table the admin Manage Records page reads.
    One source of truth means the student's logs can never drift from what
    the admin sees (same sticker, same vehicle type, same validity).
    entry_logs stays only for the live/online lookups the gate systems use.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Student Dashboard</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    {{-- Font Awesome draws the small arrow in the vehicle selector —
         without it the <i> renders as nothing and the dropdown looks like
         it has no way to open. --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/student_dashboard.css', 'resources/js/app.js', 'resources/js/auto_refresh.js', 'resources/js/live_search.js'])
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
                <div class="user-name">Hello,<br><strong>{{ strtok(auth()->user()->name ?? 'Student', ' ') }}!</strong></div>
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
    <div class="alert-bar alert-success" id="alertBar">
        <span>{{ session('success') }}</span>
        <button onclick="dismissAlert()" class="alert-close">&times;</button>
        <div class="alert-progress" id="alertProgress"></div>
    </div>
    @endif
    @if(session('error'))
    <div class="alert-bar alert-error" id="alertBar">
        <span>{{ session('error') }}</span>
        <button onclick="dismissAlert()" class="alert-close">&times;</button>
        <div class="alert-progress alert-progress-error" id="alertProgress"></div>
    </div>
    @endif

    @php
        $user = auth()->user();
        $regExpired = $user->expiration_date && $user->expiration_date->isPast();
        $stickerExpired = $vehicles->some(fn($v) => $v->valid_until && $v->valid_until->isPast());
    @endphp

    @if($regExpired)
    <div class="alert-bar alert-error">
        <span>Your registration expired on {{ $user->expiration_date->format('F j, Y') }}. Please renew to continue using campus access.</span>
    </div>
    @endif

    @if($stickerExpired)
    <div class="alert-bar alert-warning" id="stickerExpiredBanner" style="display:none; position:relative; overflow:hidden;">
        <span>One or more of your vehicle stickers have expired. Please renew to avoid access issues at the gate.</span>
        <div id="stickerExpiredProgress" style="position:absolute;bottom:0;left:0;height:3px;width:100%;background:#fff;transition:none;"></div>
    </div>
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
                    <li>&#9658; {{ auth()->user()->department_full }}</li>
                    <li>&#9658; BS Information Technology</li>
                    <li>&#9658; {{ optional($vehicle)->vehicle_type ?? 'Vehicle Type' }}</li>
                    <li>&#9658; {{ optional($vehicle)->sticker_number ?? '—' }} | {{ optional($vehicle)->plate_number ?? '—' }}</li>
                    <li class="status-badge registered">
                        &#9658; APPROVED
                    </li>
                </ul>
            </div>
        </div>
        <div class="hero-right">
            <div class="qr-panel">
                <div class="vehicle-selector" id="vehicleSelector_dash">
                    <button type="button" class="vs-trigger" onclick="toggleVehicleDropdown('dash')">
                        <span id="vsSelected_dash">Vehicle 1</span>
                        <i class="fa-solid fa-chevron-down dropdown-arrow"></i>
                    </button>
                    <div class="vs-dropdown" id="vsDropdown_dash">
                        @foreach($vehicles as $i => $v)
                            <div class="vs-option {{ $i === 0 ? 'vs-active' : '' }}" data-index="{{ $i }}" onclick="selectVehicle({{ $i }}); closeVehicleDropdown('dash');">
                                Vehicle {{ $i + 1 }}
                            </div>
                        @endforeach
                    </div>
                </div>
                @foreach($vehicles as $i => $v)
                @php $qrSrc = $v->qr_code ? 'data:image/svg+xml;base64,' . base64_encode($v->qr_code) : ''; @endphp
                <div class="dash-qr-content" id="dashQr{{ $i }}" style="{{ $i === 0 ? '' : 'display:none' }}">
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
            @php $profileQrSrc = auth()->user()->profile_qr_code ? 'data:image/svg+xml;base64,' . base64_encode(auth()->user()->profile_qr_code) : ''; @endphp
            @if ($profileQrSrc)
            <div class="profile-qr-section">
                <div class="profile-qr-label">PROFILE QR</div>
                <div class="qr-code-box">
                    <img src="{{ $profileQrSrc }}" alt="Profile QR Code">
                </div>
            </div>
            @endif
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

            <!-- Entry Logs Table (CENTRALIZED: same entry_records table as admin) -->
            {{-- data-refresh lives on the TABLE, not on this whole card: the
                 filters below sit in the header, and a region swap that took
                 the header too would destroy the box mid-typing. Same reason
                 the admin pages keep their toolbar outside the region. --}}
            <div class="logs-section">
                <div class="logs-header">
                    RECENT ENTRY LOGS
                    <form method="GET" action="{{ route('dashboard') }}" class="logs-filters">
                        <div class="logs-search">
                            <input type="text" name="search" placeholder="Search" value="{{ request('search') }}" class="live-search-input">
                            <button type="submit" class="logs-search-btn" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
                        </div>
                        <div class="logs-date" title="Filter by date">
                            <i class="fa-solid fa-calendar-days" aria-hidden="true"
                               onclick="var i=this.parentElement.querySelector('input[type=date]'); if(i.showPicker){try{i.showPicker()}catch(e){i.click()}}else{i.click()}"></i>
                            <input type="date" name="date" value="{{ request('date') }}"
                                   max="{{ \Carbon\Carbon::today()->toDateString() }}"
                                   onchange="this.form.submit()" aria-label="Filter by date">
                        </div>
                        {{-- Always in the markup: the header sits OUTSIDE the
                             swapped region, so a chip rendered only "when the
                             server saw a filter" could never appear after an
                             in-place search. The two lines of script below
                             show and hide it from the actual field values. --}}
                        <a href="{{ route('dashboard') }}" class="logs-reset" title="Clear filters" style="display:none"><i class="fa-solid fa-xmark"></i></a>
                    </form>
                </div>
                <script>
                    (function () {
                        var f = document.querySelector('.logs-filters');
                        if (!f) return;
                        var s = f.querySelector('input[name="search"]');
                        var d = f.querySelector('input[name="date"]');
                        var r = f.querySelector('.logs-reset');
                        function sync() { r.style.display = (s.value || d.value) ? '' : 'none'; }
                        s.addEventListener('input', sync);
                        d.addEventListener('change', sync);
                        sync();
                    })();
                </script>
                <div class="table-scroll logs-scroll" id="student-entry-logs" data-refresh>
                <table class="logs-table">
                    <thead>
                        <tr>
                            <th class="row-num">#</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Vehicle</th>
                            <th>Sticker No.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($entryLogs as $log)
                        <tr>
                            <td class="row-num">{{ $loop->iteration }}</td>
                            <td>{{ $log->entry_date->format('F d, Y') }}</td>
                            <td>{{ \Carbon\Carbon::parse($log->entry_time)->format('h:i:s A') }}</td>
                            <td>{{ $log->vehicle_type ?? '—' }}</td>
                            <td>{{ $log->sticker_no ?? '—' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="no-logs">No entry logs yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>

        </div>

        <!-- Right Column -->
        <div class="right-col">

            <!-- SR Code -->
            <div class="sr-code-box">
                <div class="sr-code">{{ optional($vehicle)->sticker_number ?? auth()->user()->sr_code ?? '—' }}</div>
                <div class="coding-day">{{ \App\Helpers\CodingDay::forSticker(optional($vehicle)->sticker_number ?? '') }}</div>
            </div>

            <!-- Registration Validity — its own ids, so switching vehicles
                 can rewrite it. (The old JS hunted for ".info-box:first-child",
                 which matches nothing here: the SR-code box is the first child
                 of this column, so the box kept showing VEHICLE 1 no matter
                 which vehicle was picked.) -->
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

            <!-- Last Entry -->
            <div class="info-box">
                <div class="info-box-title">Last Entry</div>
                @if($lastEntry ?? null)
                    <div class="last-entry-day" id="lastEntryDay">
                        {{ $lastEntry->entry_date->isToday() ? 'Today' : $lastEntry->entry_date->format('F d, Y') }}
                    </div>
                    <div class="last-entry-time text-red" id="lastEntryTime">
                        {{ $lastEntry->entry_date->format('F d, Y') }} | {{ \Carbon\Carbon::parse($lastEntry->entry_time)->format('h:i:s A') }}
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
        // rewrite the Last Entry box without a reload. The dashboard reads
        // entry_records, where the date and the time are separate columns.
        $dashVehiclesJson = $vehicles->map(function ($v) use ($lastEntries) {
            $le = $lastEntries[$v->sticker_number] ?? null;
            $day = $le ? $le->entry_date : null;

            return [
                'sticker' => $v->sticker_number ?? '—',
                'plate' => $v->plate_number ?? '—',
                'type' => $v->vehicle_type ?? '—',
                'status' => $v->status ?? 'unregistered',
                'effective_status' => $v->effective_status,
                'valid' => $v->valid_until ? $v->valid_until->format('F d, Y') : '—',
                'qr' => $v->qr_code ? 'data:image/svg+xml;base64,' . base64_encode($v->qr_code) : '',
                'lastEntry' => $day ? [
                    'day' => $day->isToday() ? 'Today' : $day->format('F d, Y'),
                    'time' => $day->format('F d, Y') . ' | ' . \Carbon\Carbon::parse($le->entry_time)->format('h:i:s A'),
                ] : null,
            ];
        });
    @endphp

    <script>
        var dashVehicles = @json($dashVehiclesJson);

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
            document.getElementById('vsSelected_dash').textContent = 'Vehicle ' + (index + 1);
            document.querySelectorAll('#vsDropdown_dash .vs-option').forEach(function(el, i) {
                el.classList.toggle('vs-active', i === index);
            });
            closeVehicleDropdown('dash');
            document.querySelectorAll('.dash-qr-content').forEach(function(el, i) {
                el.style.display = i === index ? '' : 'none';
            });
            var v = dashVehicles[index];
            var infoItems = document.querySelectorAll('.hero-left .student-info ul li');
            if (infoItems.length >= 4) {
                infoItems[2].innerHTML = '&#9658; ' + v.type;
                infoItems[3].innerHTML = '&#9658; ' + v.sticker + ' | ' + v.plate;
            }
            var badge = document.querySelector('.hero-left .status-badge');
            if (badge) {
                badge.textContent = '▶ APPROVED';
                badge.className = 'status-badge registered';
            }
            document.querySelector('.sr-code-box .sr-code').textContent = v.sticker;

            // THE LAST ENTRY FOLLOWS THE VEHICLE. A vehicle with no entry of
            // its own says so, rather than keeping the previous vehicle's
            // log — which is what happened before, when the box was filled
            // once on load.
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
            // looked for ".info-box:first-child", which never matches inside
            // this column (the SR-code box is the first child), so the box
            // kept showing vehicle 1's status and validity no matter which
            // vehicle was picked.
            var statusEl = document.getElementById('regValidityStatus');
            if (statusEl) {
                statusEl.textContent = v.effective_status === 'approved' ? 'Registered' : (v.effective_status === 'expired' ? 'EXPIRED' : 'Unregistered');
                statusEl.className = v.effective_status === 'approved' ? 'text-green' : 'text-red';
            }
            var validEl = document.getElementById('regValidUntil');
            if (validEl) validEl.textContent = 'Valid Until: ' + v.valid;
        }

        function updateDateTime() {
            const now = new Date();
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'numeric', day: 'numeric' };
            document.getElementById('date').textContent = now.toLocaleDateString('en-US', dateOptions);
            document.getElementById('time').textContent = now.toLocaleTimeString('en-US');
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);

        function dismissAlert() {
            var bar = document.getElementById('alertBar');
            if (bar) {
                bar.style.transition = 'opacity 0.3s';
                bar.style.opacity = '0';
                setTimeout(function() { bar.remove(); }, 300);
            }
        }
        setTimeout(dismissAlert, 8000);

        (function() {
            var banner = document.getElementById('stickerExpiredBanner');
            if (!banner) return;
            if (sessionStorage.getItem('stickerExpiredSeen')) return;
            banner.style.display = '';
            sessionStorage.setItem('stickerExpiredSeen', '1');
            var bar = document.getElementById('stickerExpiredProgress');
            var duration = 8000;
            var start = Date.now();
            function animate() {
                var elapsed = Date.now() - start;
                var pct = Math.max(0, 100 - (elapsed / duration * 100));
                if (bar) bar.style.width = pct + '%';
                if (pct > 0) {
                    requestAnimationFrame(animate);
                } else {
                    banner.style.transition = 'opacity 0.3s';
                    banner.style.opacity = '0';
                    setTimeout(function() { banner.style.display = 'none'; }, 300);
                }
            }
            requestAnimationFrame(animate);
        })();
    </script>

    {{-- The chosen vehicle follows the student between pages. --}}
    @include('partials.vehicle_selection', ['list' => 'dashVehicles', 'select' => 'selectVehicle'])

</body>
</html>
