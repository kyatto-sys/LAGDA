{{--
    ADMIN PAGE: The full details of an application — the form data, the uploaded documents, the duplicate plate check, and the Approve/Reject buttons.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Request Detail</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css'])
    @vite(['resources/css/header_sidebar.css'])
    @vite(['resources/css/vehicleRegistration.css'])
    @vite(['resources/css/admin_verify_show.css'])
    @vite(['resources/css/breadcrumb.css'])

    <style>
        /* ── Mobile: content drops to 11px, the same treatment Account
           Detail (admin_accounts_show) got. This page — "Additional Vehicle
           Application" for that request type — carried NO breakpoint of its
           own: the 30px .form-title-readonly and 13px body text left the
           readonly form far taller than the phone showing it. Everything
           below is <=700px only, so desktop keeps its comfortable size, and
           it is scoped to this page's own containers so the student-facing
           /vehicleregistration form (which shares admin_main.css,
           vehicleRegistration.css and the generic input rules) is untouched. */

        /* ── Print / Download sit inside the section heading ─────────────
           The h1 is a plain block here, so margin-left:auto on the span
           would do nothing — it has to become a flex row first. flex-wrap
           lets the two buttons drop to their own line instead of being
           squeezed (and pushed off the edge) when the heading is long:
           "Application for Additional Vehicle" is ~1.7x the width of
           Account Detail's "Vehicle Registration", so at 375px it and the
           buttons cannot honestly share a row. Same shape Account Detail
           uses for its own heading. */
        .form-wrapper .form-title-readonly {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px 12px;
        }
        .form-title-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 0 0 auto;
            margin-left: auto;
        }

        /* ── Approve / Reject sit side by side ────────────────────────────
           admin_verify_show.css already lays .detail-actions out as a row
           (display:flex, justify-content:center) but never sets
           flex-direction, so admin_main.css's own responsive rule —
           `.detail-actions { flex-direction: column }` — slips through and
           stacks the two buttons one over the other on a phone. Restating
           row here cancels it for this page; the buttons are ~94px and
           ~79px wide at the mobile size, so 375px holds both with room to
           spare. Desktop already rendered as a row, so nothing moves there. */
        .detail-actions { flex-direction: row; }

        /* ── Print / Download buttons ────────────────────────────────────
           Lifted verbatim from Account Detail: its btn styles live in that
           page's own <style>, not in any stylesheet this page also loads,
           so the markup would otherwise render as bare unstyled anchors. */
        .btn-print-account {
            background: #fff;
            color: #8B0000;
            border: 1.5px solid #8B0000;
            padding: 6px 16px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            white-space: nowrap;
            transition: background 0.2s;
        }
        .btn-print-account:hover { background: #f5e9e9; }
        /* The short label is the mobile twin of .btn-label; hidden here so
           a button never reads "Print Print". */
        .btn-label-short { display: none; }

        @media (max-width: 700px) {
            /* Breadcrumb — scoped to .records-panel because .breadcrumb
               lives directly under it, not inside a header wrapper. */
            .records-panel .breadcrumb,
            .records-panel .breadcrumb a,
            .records-panel .breadcrumb-sep { font-size: 11px; }

            /* Badges: the same one-row treatment as Account Detail, but this
               row starts out WIDER — "Type: Additional Vehicle" runs 25px
               longer than "Type: Registration", so at Account Detail's exact
               settings (9px / 3px 6px / gap 5) it measured 310px against the
               309px available and still wrapped to two lines. Three levers
               then: clock hidden (.badge-time) — dropping the time is what
               actually buys the room, font size alone never closed it on
               Account Detail either — 8.5px type, 3px 5px padding and a 4px
               gap. Measured: ~288 <= 309, one row. */
            .detail-info { gap: 4px; }
            .detail-info .detail-badge { padding: 3px 5px; }
            .detail-info .detail-badge,
            .detail-info .detail-badge strong { font-size: 8.5px; }
            .badge-time { display: none; }

            /* Flash messages */
            .alert-success, .alert-error { font-size: 11px; }

            /* Registration form contents */
            .form-wrapper { font-size: 11px; }
            /* 40px of side gutter is 80px of a 375px screen — same call
               Account Detail made, lifting available width to 277px. */
            .form-wrapper { padding: 32px 16px; }
            .form-wrapper .form-title-readonly {
                font-size: 13px;
                padding-bottom: 8px;
                margin-bottom: 12px;
                /* Same column-gap Account Detail gave its own title row —
                   keeps the buttons off the heading text when they do fit. */
                gap: 10px 6px;
            }
            .form-wrapper .form-title-actions { gap: 6px; }
            /* Account Detail's exact mobile box for these two: 10px / 6px,
               both icons kept (dropping them is what made the old header
               buttons collapse into labels alone). With the gutter already
               at 16px, a 13-char heading such as "Vehicle Registration"
               measures 129 + 6 + 128 = 269 against 277 — it fits. The
               34-char "Application for Additional Vehicle" cannot: it runs
               ~219 and the flex-wrap above drops the buttons to their own
               right-aligned line rather than shoving them off screen. */
            .form-wrapper .form-title-actions .btn-print-account {
                font-size: 10px;
                padding: 6px 6px;
            }

            /* Floating labels: each readonly box now names itself
               ("First Name", "Middle Name", ...) exactly as Account Detail
               does. .form-wrapper .float-field > label is (0,2,0), which
               loses to the float-up rule (0,2,1) — so a field holding a
               value still shows its label at the top at 10.5px; this only
               sets the size of a field that is EMPTY and resting, where the
               label sits centred as the placeholder. 15px would tower over
               the 11px form around it. */
            .form-wrapper .float-field > label { font-size: 11px; }

            /* Approve / Reject — sized in one place now: the shared spec in
               admin_verify_show.css (36px tall, 14px type, 22px sides) still
               fits two side by side at 375px with room to spare, so nothing
               about the buttons is restated here — only the row tightens. */
            .detail-actions { gap: 8px; }
            .form-wrapper .section-title { font-size: 11px; margin: 12px 0 8px; }
            .form-wrapper .doc-panel-title { font-size: 11px; }
            /* input[type="text"] from vehicleRegistration.css sits at
               (0,1,1); the extra .form-wrapper class raises this to
               (0,2,1) so it actually wins. */
            .form-wrapper input[type="text"],
            .form-wrapper input[type="email"],
            .form-wrapper select {
                font-size: 11px;
                padding: 8px 10px;
            }
            .form-wrapper .checkbox-row { font-size: 11px; margin: 12px 0 6px; }
            .form-wrapper .upload-item p,
            .form-wrapper .doc-link,
            .form-wrapper .no-docs { font-size: 11px; }
            .form-wrapper .plate-duplicate-warning { font-size: 11px; padding: 10px 12px; }
            .form-wrapper .plate-duplicate-warning i { font-size: 14px; }

            /* Approve / Reject (.btn-submit) are deliberately NOT shrunk:
               action buttons keep their tap size here, exactly as Account
               Detail holds its own actions at 13px rather than 11px. */
        }
    </style>
</head>
<body>

    @php
        // Every field the admin reads is filled before the form is drawn:
        // this record, over the account's earlier approved applications,
        // over the account itself, with '—' closing any hole left. One rule
        // shared with Manage Account's profile view and the printed PDF.
        $data = \App\Helpers\RegistrationFormBackfill::fill($req->form_data ?? [], $req->user, $req);
        $sr   = $req->user->sr_code ?? ($data['sr_code'] ?? '—');
        $hasGuardian = ($data['own_vehicle'] ?? null) !== 'on';

        $provinceMap = [
            'MM'=>'Metro Manila','ABR'=>'Abra','APA'=>'Apayao','BEN'=>'Benguet','IFU'=>'Ifugao',
            'KAL'=>'Kalinga','MOU'=>'Mountain Province','ILN'=>'Ilocos Norte','ILS'=>'Ilocos Sur',
            'LUN'=>'La Union','PAN'=>'Pangasinan','BTN'=>'Batanes','CAG'=>'Cagayan','ISA'=>'Isabela',
            'NUV'=>'Nueva Vizcaya','QUI'=>'Quirino','AUR'=>'Aurora','BAN'=>'Bataan','BUL'=>'Bulacan',
            'NUE'=>'Nueva Ecija','PAM'=>'Pampanga','TAR'=>'Tarlac','ZMB'=>'Zambales','BTG'=>'Batangas',
            'CAV'=>'Cavite','LAG'=>'Laguna','QUE'=>'Quezon','RIZ'=>'Rizal','MAD'=>'Marinduque',
            'MDC'=>'Occidental Mindoro','MDR'=>'Oriental Mindoro','PLW'=>'Palawan','ROM'=>'Romblon',
            'ALB'=>'Albay','CAN'=>'Camarines Norte','CAS'=>'Camarines Sur','CAT'=>'Catanduanes',
            'MAS'=>'Masbate','SOR'=>'Sorsogon','AKL'=>'Aklan','ANT'=>'Antique','CAP'=>'Capiz',
            'GUI'=>'Guimaras','ILI'=>'Iloilo','NEC'=>'Negros Occidental','BOH'=>'Bohol','CEB'=>'Cebu',
            'NER'=>'Negros Oriental','SIG'=>'Siquijor','BIL'=>'Biliran','EAS'=>'Eastern Samar',
            'LEY'=>'Leyte','NSA'=>'Northern Samar','WSA'=>'Samar','SLE'=>'Southern Leyte',
            'ZAN'=>'Zamboanga del Norte','ZAS'=>'Zamboanga del Sur','ZSI'=>'Zamboanga Sibugay',
            'BUK'=>'Bukidnon','CAM'=>'Camiguin','LAN'=>'Lanao del Norte','MSC'=>'Misamis Occidental',
            'MSR'=>'Misamis Oriental','COM'=>'Compostela Valley','DAV'=>'Davao del Norte',
            'DAS'=>'Davao del Sur','DAC'=>'Davao Occidental','DAO'=>'Davao Oriental','NCO'=>'Cotabato',
            'SAR'=>'Sarangani','SCO'=>'South Cotabato','SUK'=>'Sultan Kudarat','AGN'=>'Agusan del Norte',
            'AGS'=>'Agusan del Sur','DIN'=>'Dinagat Islands','SUN'=>'Surigao del Norte',
            'SUR'=>'Surigao del Sur','BAS'=>'Basilan','LAS'=>'Lanao del Sur','MAG'=>'Maguindanao',
            'SLU'=>'Sulu','TAW'=>'Tawi-tawi',
        ];
        $provFields = ['full_address_province', 'guardian_address_province'];
        foreach ($provFields as $f) {
            if (!empty($data[$f]) && isset($provinceMap[strtoupper($data[$f])])) {
                $data[$f] = $provinceMap[strtoupper($data[$f])];
            }
        }

        $skipTitle = ['sr_code', 'gsuite_account', 'contact_number', 'postal_code', 'guardian_contact', 'guardian_postal_code', 'plate_number', 'own_vehicle'];
        foreach ($data as $k => $v) {
            if ($v && !in_array($k, $skipTitle)) {
                $data[$k] = ucwords(mb_strtolower($v));
            }
        }
    @endphp

    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <div class="logo">
                <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
            </div>
            <div class="header-text">
                <h1>Batangas State University - JPLPC Malvar</h1>
                <div class="univ-tag">The National Engineering University</div>
                <p>Logging Automation for Gate-entry Data Acquisition System | Admin Panel</p>
            </div>
        </div>
        <div class="header-right">
            @include('partials.admin_sidebar_toggle')
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fa-solid fa-circle-user"></i>
                </div>
                <div class="user-name">Hello<br><strong>{{ auth('admin')->user()->name ?? 'Admin' }}!</strong></div>
            </div>
            <div class="datetime">
                <span id="date"></span><br>
                <span id="time"></span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>

    <div class="layout">

        <!-- Sidebar -->
@include('partials.admin_sidebar')

        <!-- Main Content -->
        <div class="main-content">
            <div class="records-panel">

                <!-- Breadcrumb -->
                @include('partials.breadcrumb', ['items' => [
                    ['label' => 'Verify Documents', 'url' => route('admin.verify_document')],
                    ['label' => $sr],
                ]])

                <h2 class="page-title">{{ $req->type === 'additional_vehicle' ? 'Additional Vehicle Application' : 'Request Detail' }} — {{ $sr }}</h2>

                {{-- A quiet note under the title: this request repaints
                     itself every few seconds, and says when it last heard
                     back. --}}
                <div class="live-indicator">
                    <i class="fa-solid fa-arrows-rotate"></i>
                    Auto-refreshes every 8s · updated <span class="live-indicator__time" id="liveUpdatedAt">--:--:--</span>
                </div>

                @if(session('success'))
                    <div class="alert-success">{{ session('success') }}</div>
                @endif

                {{-- The approve/reject answer comes back HERE (redirect back
                     to this page), so its refusal is shown as the panel's
                     own dialog: without it a refused approval — "already
                     has 2 registered vehicles", a duplicate plate — looked
                     like a button that simply did not press.

                     And the reason is asked BEFORE the press: a request
                     that cannot be approved (a plate somebody else already
                     holds, a student already carrying two vehicles, this
                     same person registering again) opens with the dialog
                     already up, so the admin is told why the button will
                     not go through. --}}
                @include('partials.approve_refusal', [
                    'reason' => $req->status === 'pending'
                        ? \App\Helpers\ApprovalBlocker::reason($req)
                        : null,
                ])

                {{-- THE WHOLE REQUEST, LIVE. If another admin approves or
                     rejects this application while the page is open, the
                     status and everything under it follow without the admin
                     having to reload and guess whether what they see is
                     still true. --}}
                <div id="verify-detail" data-refresh>
                <div class="detail-info">
                    <span class="detail-badge">Status: <strong>{{ ucfirst($req->status) }}</strong></span>
                    <span class="detail-badge">Type: <strong>{{ $req->type === 'additional_vehicle' ? 'Additional Vehicle' : ucfirst($req->type) }}</strong></span>
                    {{-- The clock lives in its own span so phones can drop it
                         (.badge-time) and still fit all three badges on one
                         row; laptops keep the full timestamp. --}}
                    <span class="detail-badge">Submitted: <strong>{{ \Carbon\Carbon::parse($req->created_at)->format('m/d/Y') }}<span class="badge-time">{{ \Carbon\Carbon::parse($req->created_at)->format(' h:i:s A') }}</span></strong></span>
                </div>

                <!-- Registration Form (read-only) -->
                <div class="form-wrapper">
                    {{-- Print and Download describe THIS application, so they
                         hang off the section heading the way Account Detail
                         hangs its own off "Vehicle Registration". No Delete
                         / Remove / Sticker here — those belong to an
                         account, not to an application. --}}
                    <h1 class="form-title-readonly">
                        {{ $req->type === 'additional_vehicle' ? 'Application for Additional Vehicle' : 'Vehicle Registration' }}
                        <span class="form-title-actions">
                            <a href="{{ route('admin.verify_detail.print', $req) }}" data-print-pdf target="_blank" class="btn-print-account" title="Print this application"><i class="fa-solid fa-print"></i><span class="btn-label">Print</span><span class="btn-label-short">Print</span></a>
                            <a href="{{ route('admin.verify_detail.download', $req) }}" class="btn-print-account" title="Download this application"><i class="fa-solid fa-download"></i><span class="btn-label">Download</span><span class="btn-label-short">Download</span></a>
                        </span>
                    </h1>

                    <h2 class="section-title">Personal Information</h2>
                    <div class="row row-4">
                        <div class="float-field"><input type="text" value="{{ $data['first_name'] ?? '' }}" readonly placeholder=" "><label>First Name</label></div>
                        <div class="float-field"><input type="text" value="{{ $data['middle_name'] ?? '' }}" readonly placeholder=" "><label>Middle Name</label></div>
                        <div class="float-field"><input type="text" value="{{ $data['last_name'] ?? '' }}" readonly placeholder=" "><label>Last Name</label></div>
                        <div class="float-field"><input type="text" value="{{ $data['sr_code'] ?? '' }}" readonly placeholder=" "><label>SR Code</label></div>
                    </div>

                    <div class="row row-2">
                        <div class="float-field"><input type="email" value="{{ $data['gsuite_account'] ?? '' }}" readonly placeholder=" "><label>GSuite Account</label></div>
                        <div class="float-field"><input type="text" value="{{ $data['contact_number'] ?? '' }}" readonly placeholder=" "><label>Contact Number</label></div>
                    </div>

                    <div class="row row-1">
                        <div class="float-field"><input type="text" value="{{ $data['full_address_street'] ?? '' }}" readonly placeholder=" "><label>Street Address</label></div>
                    </div>

                    <div class="address-group">
                        <div class="float-field"><input type="text" value="{{ $data['full_address_province'] ?? '' }}" readonly placeholder=" "><label>Province</label></div>
                        <div class="float-field"><input type="text" value="{{ $data['full_address_city'] ?? '' }}" readonly placeholder=" "><label>City / Municipality</label></div>
                        <div class="float-field"><input type="text" value="{{ $data['postal_code'] ?? '' }}" readonly placeholder=" "><label>Postal Code</label></div>
                    </div>

                    <label class="checkbox-row">
                        <input type="checkbox" {{ ($data['own_vehicle'] ?? null) === 'on' ? 'checked' : '' }} disabled>
                        <span>Vehicle is registered under my name</span>
                    </label>

                    <div id="guardianSection" class="{{ $hasGuardian ? 'section-visible' : 'section-hidden' }}">
                        <h2 class="section-title">Guardian Information</h2>
                        <div class="row row-2">
                            <div class="float-field"><input type="text" value="{{ $data['guardian_name'] ?? '' }}" readonly placeholder=" "><label>Guardian Name</label></div>
                            <div class="float-field"><input type="text" value="{{ $data['guardian_contact'] ?? '' }}" readonly placeholder=" "><label>Guardian Contact Number</label></div>
                        </div>

                        <div class="row row-1">
                            <div class="float-field"><input type="text" value="{{ $data['guardian_address_street'] ?? '' }}" readonly placeholder=" "><label>Street Address</label></div>
                        </div>

                        <div class="address-group">
                            <div class="float-field"><input type="text" value="{{ $data['guardian_address_province'] ?? '' }}" readonly placeholder=" "><label>Province</label></div>
                            <div class="float-field"><input type="text" value="{{ $data['guardian_address_city'] ?? '' }}" readonly placeholder=" "><label>City / Municipality</label></div>
                            <div class="float-field"><input type="text" value="{{ $data['guardian_postal_code'] ?? '' }}" readonly placeholder=" "><label>Postal Code</label></div>
                        </div>
                    </div>

                    <h2 class="section-title">Vehicle Information</h2>

                    @if($duplicatePlate && $req->status === 'pending')
                    <div class="plate-duplicate-warning">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span>
                            <strong>Duplicate Plate Number:</strong>
                            "{{ $data['plate_number'] ?? '' }}" is already registered to
                            <strong>{{ $duplicatePlate->user->name ?? 'another student' }}</strong>
                            (SR Code: {{ $duplicatePlate->user->sr_code ?? '—' }}).
                            Approving this will overwrite the existing record.
                        </span>
                    </div>
                    @endif

                    <div class="row row-2">
                        <div class="float-field"><input type="text" value="{{ $data['plate_number'] ?? '' }}" readonly placeholder=" "><label>Plate Number</label></div>
                        <div class="float-field"><input type="text" value="{{ $data['vehicle_color'] ?? '' }}" readonly placeholder=" "><label>Color</label></div>
                    </div>

                    <div class="row row-2">
                        <div class="float-field"><input type="text" value="{{ $data['vehicle_model'] ?? '' }}" readonly placeholder=" "><label>Make / Model</label></div>
                        <div class="float-field"><input type="text" value="{{ $data['vehicle_type'] ?? '' }}" readonly placeholder=" "><label>Vehicle Type</label></div>
                    </div>

                    <h2 class="section-title section-title--docs">Submitted Documents</h2>

                    @php
                        // Declared by BOTH detail views — and a view can be
                        // rendered more than once in a single process (the
                        // suite runs everything in one), so the second include
                        // would redeclare the function and be fatal. Only the
                        // first page to reach it claims it.
                        if (!function_exists('docIcon')) {
                            function docIcon($ext) {
                                if (in_array($ext, ['pdf'])) return '<i class="fa-solid fa-file-pdf"></i>';
                                if (in_array($ext, ['jpg','jpeg','png'])) return '<i class="fa-solid fa-file-image"></i>';
                                return '<i class="fa-solid fa-file"></i>';
                            }
                        }
                        $docs = collect($req->documents ?? [])->map(function ($d) {
                            $ext = pathinfo($d['path'], PATHINFO_EXTENSION);
                            $d['url'] = \Illuminate\Support\Facades\Storage::url($d['path']);
                            $d['ext'] = $ext ?: ($d['type'] ?? 'file');
                            return $d;
                        })->keyBy('label');
                    @endphp

                    @if($hasGuardian)
                    <div class="upload-modal__panel upload-modal__panel--static">
                        <div class="upload-modal__header">
                            <h3 class="doc-panel-title">Guardian Requirements</h3>
                        </div>
                        <div class="upload-item">
                            <div>
                                <strong>1. Authorization Letter</strong>
                                <p>Upload the signed authorization letter here (PDF).</p>
                            </div>
                            @php $al = $docs->get('Authorization Letter'); @endphp
                            @if($al)
                                <a href="{{ $al['url'] }}" target="_blank" class="doc-link">{{ $al['label'] }}</a>
                            @else
                                <span class="no-docs">Not uploaded</span>
                            @endif
                        </div>
                        <div class="upload-item">
                            <div>
                                <strong>2. Valid ID with 3 Signatures</strong>
                                <p>Upload the valid ID showing the 3 signature placements here (JPG or PDF).</p>
                            </div>
                            @php $vi = $docs->get('Guardian Valid ID'); @endphp
                            @if($vi)
                                <a href="{{ $vi['url'] }}" target="_blank" class="doc-link">{{ $vi['label'] }}</a>
                            @else
                                <span class="no-docs">Not uploaded</span>
                            @endif
                        </div>
                    </div>
                    @endif

                    <div class="upload-modal__panel upload-modal__panel--static">
                        <div class="upload-modal__header">
                            <h3 class="doc-panel-title">Vehicle Requirements</h3>
                        </div>
                        <div class="upload-item">
                            <div>
                                <strong>1. Official Receipt (OR)</strong>
                                <p>Upload the OR file here (PDF).</p>
                            </div>
                            @php $or = $docs->get('Official Receipt'); @endphp
                            @if($or)
                                <a href="{{ $or['url'] }}" target="_blank" class="doc-link">{{ $or['label'] }}</a>
                            @else
                                <span class="no-docs">Not uploaded</span>
                            @endif
                        </div>
                        <div class="upload-item">
                            <div>
                                <strong>2. Certificate of Registration (CR)</strong>
                                <p>Upload the CR file here (PDF).</p>
                            </div>
                            @php $cr = $docs->get('Certificate of Registration'); @endphp
                            @if($cr)
                                <a href="{{ $cr['url'] }}" target="_blank" class="doc-link">{{ $cr['label'] }}</a>
                            @else
                                <span class="no-docs">Not uploaded</span>
                            @endif
                        </div>
                        <div class="upload-item">
                            <div>
                                <strong>3. Driver's License</strong>
                                <p>Upload the applicant's driver's license here (JPG or PDF).</p>
                            </div>
                            @php $dl = $docs->get("Driver's License"); @endphp
                            @if($dl)
                                <a href="{{ $dl['url'] }}" target="_blank" class="doc-link">{{ $dl['label'] }}</a>
                            @else
                                <span class="no-docs">Not uploaded</span>
                            @endif
                        </div>
                    </div>

                    <div class="detail-actions">
                        <form method="POST" action="{{ route('admin.approve', $req->id) }}" class="form-inline">
                            @csrf
                            <button type="submit" class="btn-submit btn-approve">
                                <i class="fa-solid fa-check"></i> Approve
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.reject', $req->id) }}" class="form-inline">
                            @csrf
                            <button type="submit" class="btn-submit btn-reject">
                                <i class="fa-solid fa-xmark"></i> Reject
                            </button>
                        </form>
                    </div>
                </div>
                </div>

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

    @include('partials.print_pdf')
    @include('partials.live_refresh')

</body>
</html>
