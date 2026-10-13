{{--
    STUDENT PAGE: The vehicle QR code — where the QR can be downloaded as PNG (to print and stick on the vehicle).
--}}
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
        <div class="header-left">
            <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo"></div>
            <div class="header-text">
                <h1>Batangas State University</h1>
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
                    <li>&#9658; {{ auth()->user()->department_full }}</li>
                    <li>&#9658; BS Information Technology</li>
                    <li>&#9658; <span id="vehicleInfoType">{{ optional($vehicles->first())->vehicle_type ?? '—' }}</span></li>
                    <li>&#9658; <span id="vehicleInfoSticker">{{ optional($vehicles->first())->sticker_number ?? '—' }} | {{ optional($vehicles->first())->plate_number ?? '—' }}</span></li>
                    <li class="status-badge registered" id="vehicleInfoStatus">
                        &#9658; APPROVED
                    </li>
                </ul>
            </div>
        </div>
        <div class="hero-right">
            <div class="qr-panel">
                <div class="vehicle-selector" id="vehicleSelector">
                    <button type="button" class="vs-trigger" onclick="toggleVehicleDropdown()">
                        <span id="vsSelected">Vehicle 1</span>
                        <i class="fa-solid fa-chevron-down dropdown-arrow"></i>
                    </button>
                    <div class="vs-dropdown" id="vsDropdown">
                        @foreach($vehicles as $i => $v)
                            <div class="vs-option {{ $i === 0 ? 'vs-active' : '' }}" data-index="{{ $i }}" onclick="selectVehicle({{ $i }}); closeVehicleDropdown();">
                                Vehicle {{ $i + 1 }}
                            </div>
                        @endforeach
                    </div>
                </div>
                @foreach($vehicles as $i => $v)
                @php $qrSrc = $v->qr_code ? 'data:image/svg+xml;base64,' . base64_encode($v->qr_code) : ''; @endphp
                <div class="vehicle-qr-content" id="vehicleQr{{ $i }}" style="{{ $i === 0 ? '' : 'display:none' }}">
                    <div class="qr-code-box">
                        @if($v->qr_code)
                            <img src="{{ $qrSrc }}" alt="QR Code" id="qrImg{{ $i }}">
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

        <!-- Left: QR Card -->
        <div class="left-col">

            <!-- Breadcrumb -->
            <nav class="breadcrumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span class="breadcrumb-sep">›</span>
                <span class="breadcrumb-current">Generate QR Code</span>
            </nav>

            {{-- QR Card — drawn by the server as ONE PNG (the university seal, the
                 university line, the student's name in caps, then the
                 code). Printing it, downloading it, and "Save image as" on
                 it all hand back the same document.

                 The ?v= is the mtime of the drawing code: whenever the card
                 changes, the URL changes with it, so the browser cannot keep
                 showing an older card from its cache. --}}
            @foreach($vehicles as $i => $v)
            <div class="qr-card qr-card-selectable" id="qrCard{{ $i }}" style="{{ $i === 0 ? '' : 'display:none' }}">
                <img src="{{ route('vehicle.qr.card', $v) }}?v={{ (int) @filemtime(app_path('Services/StudentQrCardImage.php')) }}"
                     alt="QR card — {{ \App\Helpers\NameFormat::forQr(auth()->user()->name) }}"
                     class="qr-card-image">
            </div>
            @endforeach

            <!-- Buttons -->
            <div class="qr-actions">
                @php
                    $firstVehicle = $vehicles->first();
                    $firstUrl = $firstVehicle ? route('vehicle.qr.png', $firstVehicle) : '#';
                @endphp
                <a id="downloadLink" href="#" data-url="{{ $firstUrl }}" class="btn-download">
                    <i class="fa-solid fa-download"></i> Download Card
                </a>
                <button onclick="window.print()" class="btn-print">
                    <i class="fa-solid fa-print"></i> Print
                </button>
            </div>

        </div>

        <!-- Right Sidebar -->
        <div class="right-col">

            <div class="sr-code-box">
                <div class="sr-code" id="srCodeBoxSticker">{{ optional($vehicles->first())->sticker_number ?? '—' }}</div>
                <div class="coding-day" id="codingDayDisplay">{{ \App\Helpers\CodingDay::forSticker(optional($vehicles->first())->sticker_number ?? '') }}</div>
            </div>

            <div class="info-box">
                <div class="info-box-title">Registration Validity</div>
                <div class="info-row">
                    Status: <span id="infoStatusText" class="{{ (optional($vehicles->first())->effective_status ?? '') === 'approved' ? 'text-green' : 'text-red' }}">
                        @if(optional($vehicles->first())->effective_status === 'expired') EXPIRED @elseif(optional($vehicles->first())->effective_status === 'approved') Registered @else Unregistered @endif
                    </span>
                </div>
                <div class="info-row">
                    Valid Until: <span id="infoValidUntil">{{ optional(optional($vehicles->first())->valid_until)->format('F d, Y') ?? '—' }}</span>
                </div>
            </div>

            <div class="info-box">
                <div class="info-box-title">Last Entry</div>
                {{-- The two lines carry ids because the vehicle selector
                     switches vehicles WITHOUT a reload: the box has to be
                     rewritten in place, and a vehicle with no entry of its
                     own says so rather than borrowing another's. --}}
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

<script>
    @php
        // Each vehicle carries its OWN last entry, so switching vehicles can
        // rewrite the Last Entry box without a reload.
        $vehiclesJson = $vehicles->map(function ($v) use ($lastEntries) {
            $le = $lastEntries[$v->sticker_number] ?? null;
            $at = $le ? \Carbon\Carbon::parse($le->scanned_at) : null;

            return [
                'sticker' => $v->sticker_number ?? '—',
                'plate' => $v->plate_number ?? '—',
                'type' => $v->vehicle_type ?? '—',
                'status' => $v->status ?? 'unregistered',
                'effective_status' => $v->effective_status,
                'valid' => $v->valid_until ? $v->valid_until->format('F d, Y') : '—',
                'qr' => $v->qr_code ? 'data:image/svg+xml;base64,' . base64_encode($v->qr_code) : '',
                'downloadUrl' => route('vehicle.qr.png', $v),
                'lastEntry' => $at ? [
                    'day' => $at->isToday() ? 'Today' : $at->format('F d, Y'),
                    'time' => $at->format('F d, Y | h:i:s A'),
                ] : null,
            ];
        });
    @endphp

    var vehicles = @json($vehiclesJson);

    function toggleVehicleDropdown() {
        document.getElementById('vsDropdown').classList.toggle('vs-open');
    }
    function closeVehicleDropdown() {
        document.getElementById('vsDropdown').classList.remove('vs-open');
    }
    document.addEventListener('click', function(e) {
        var sel = document.getElementById('vehicleSelector');
        if (sel && !sel.contains(e.target)) closeVehicleDropdown();
    });

    function selectVehicle(index) {
        document.getElementById('vsSelected').textContent = 'Vehicle ' + (index + 1);
        document.querySelectorAll('.vs-option').forEach(function(el, i) {
            el.classList.toggle('vs-active', i === index);
        });
        closeVehicleDropdown();
        document.querySelectorAll('.vehicle-qr-content').forEach(function(el, i) {
            el.style.display = i === index ? '' : 'none';
        });
        document.querySelectorAll('.qr-card-selectable').forEach(function(el, i) {
            el.style.display = i === index ? '' : 'none';
        });
        var v = vehicles[index];
        document.getElementById('vehicleInfoType').textContent = v.type;
        document.getElementById('vehicleInfoSticker').textContent = v.sticker + ' | ' + v.plate;
        var badge = document.getElementById('vehicleInfoStatus');
        badge.textContent = '▶ APPROVED';
        badge.className = 'status-badge registered';
        var link = document.getElementById('downloadLink');
        if (v.qr) { link.dataset.url = v.downloadUrl; link.style.display = ''; }
        else { link.dataset.url = ''; link.style.display = 'none'; }
        document.getElementById('infoStatusText').textContent = v.effective_status === 'approved' ? 'Registered' : (v.effective_status === 'expired' ? 'EXPIRED' : 'Unregistered');
        document.getElementById('infoStatusText').className = v.effective_status === 'approved' ? 'text-green' : 'text-red';
        document.getElementById('infoValidUntil').textContent = v.valid;
        document.getElementById('srCodeBoxSticker').textContent = v.sticker;

        // THE LAST ENTRY FOLLOWS THE VEHICLE. A vehicle with no entry of its
        // own says so, rather than keeping the previous vehicle's log — which
        // is what happened before, when the box was filled once on load.
        var le = v.lastEntry;
        var leDay = document.getElementById('lastEntryDay');
        var leTime = document.getElementById('lastEntryTime');
        if (leDay) leDay.textContent = le ? le.day : 'No entries yet.';
        if (leTime) {
            leTime.textContent = le ? le.time : '';
            leTime.style.display = le ? '' : 'none';
        }

        var digits = v.sticker.replace(/[^0-9]/g, '');
        if (digits === '') {
            document.getElementById('codingDayDisplay').textContent = 'None';
        } else {
            var lastDigit = digits.slice(-1);
            var codingMap = { '0,9': 'Monday', '7,8': 'Tuesday', '5,6': 'Wednesday', '3,4': 'Thursday', '1,2': 'Friday' };
            var today = new Date().toLocaleDateString('en-US', { weekday: 'long' });
            if (today === 'Saturday' || today === 'Sunday') {
                document.getElementById('codingDayDisplay').textContent = 'No coding on ' + today;
            } else {
                var found = false;
                for (var key in codingMap) {
                    if (key.split(',').includes(lastDigit)) {
                        document.getElementById('codingDayDisplay').textContent = codingMap[key];
                        found = true;
                        break;
                    }
                }
                if (!found) {
                    document.getElementById('codingDayDisplay').textContent = today;
                }
            }
        }
    }

    // The route hands back a PDF card (the same sheet Print shows), so the
    // download keeps that type — naming it .png is what made the browser say
    // it could not read the file. The filename is read from the SAME response
    // so it always matches the student and the vehicle.
    document.getElementById('downloadLink').addEventListener('click', function(e) {
        e.preventDefault();
        var url = this.dataset.url;
        if (!url) return;

        fetch(url)
            .then(function(r) {
                var match = /filename="?([^";]+)"?/.exec(r.headers.get('Content-Disposition') || '');
                return r.blob().then(function(blob) {
                    return { blob: blob, name: match ? match[1] : 'QR_Card.pdf' };
                });
            })
            .then(function(file) {
                var a = document.createElement('a');
                a.href = URL.createObjectURL(file.blob);
                a.download = file.name;
                document.body.appendChild(a);
                a.click();
                a.remove();
                URL.revokeObjectURL(a.href);
            });
    });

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