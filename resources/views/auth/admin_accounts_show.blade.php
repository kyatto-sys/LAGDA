{{--
    ADMIN PAGE: Full details of ONE student — their registration form, vehicles, and the actions (activate/deactivate/sticker update/delete).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Account Detail</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css', 'resources/css/vehicleRegistration.css', 'resources/css/admin_verify_show.css', 'resources/css/breadcrumb.css'])
    <style>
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
            transition: background 0.2s;
        }
        .btn-print-account:hover { background: #f5e9e9; }

        /* ── Remove one vehicle ───────────────────────────────────────────
           Deliberately NOT the same family as .btn-delete-account:
             account = solid maroon + user icon   (nuclear, deletes everything)
             vehicle = amber outline + car icon   (scoped, account survives)
           Different colour, icon, verb and fill so the two can never be
           mistaken for each other at a glance. */
        .vehicle-delete-form { flex-shrink: 0; }
        .btn-delete-vehicle {
            background: #fffbeb;
            color: #92400e;
            border: 2px dashed #d97706;
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            white-space: nowrap;
            transition: background 0.2s, border-color 0.2s;
        }
        .btn-delete-vehicle i { color: #b45309; font-size: 13px; }
        .btn-delete-vehicle:hover {
            background: #fef3c7;
            border-color: #b45309;
        }
        /* Below 640px admin_main.css stacks .sticker-edit vertically, so the
           button drops under the sticker field instead of forcing a row. */
        @media (max-width: 640px) {
            .vehicle-delete-form { width: 100%; }
            .btn-delete-vehicle { width: 100%; justify-content: center; }
        }

        /* admin_main.css turns .sticker-form into a column below 768px,
           which pushes the save button onto its own centred line. The field
           and its save button belong side by side at every width, so the
           row direction is re-asserted here (0,2,0 beats its 0,1,0). */
        .sticker-edit .sticker-form {
            flex-direction: row;
            align-items: center;
        }
        .sticker-edit .sticker-input { flex: 1 1 auto; min-width: 0; }
        .sticker-edit .sticker-save { flex: 0 0 auto; }

        /* ── Phone: match the Manage Accounts list scale ──────────────────
           That page runs an 18px heading over 10-11px content; this page
           was running 13-15px body text under a 20px section title, so on a
           phone the details towered over the list next door. Everything
           below drops to 11px content (the target), with a 14px step for
           the form's own title — all at <=700px only, so desktop keeps its
           comfortable size. Scoped to this page's containers so the
           student-facing /vehicleregistration form is not affected. */
        @media (max-width: 700px) {
            /* Breadcrumb, status badges, action buttons.
               .breadcrumb sits directly under .records-panel (NOT inside
               .detail-head), so it is scoped there instead. */
            .records-panel .breadcrumb,
            .records-panel .breadcrumb a,
            .records-panel .breadcrumb-sep { font-size: 11px; }

            /* All three badges must share ONE row. At 375px only 309px is
               available and the badges measured 449px total at 11px with
               the full timestamp — even 8px came to 363px, so font size
               alone could never do it. Hence 9px type, tighter padding, a
               5px gap, and the "Registered" time hidden (.badge-time) —
               that last one is what actually buys the room. */
            .detail-badges { gap: 5px; }
            .detail-badges .detail-badge { padding: 3px 6px; }
            .detail-badges .detail-badge,
            .detail-badges .detail-badge strong { font-size: 9px; }
            .badge-time { display: none; }

            /* Action buttons deliberately stay at 13px (not 11px): the
               Manage Accounts list runs its own controls well above its
               10px table text, and 11px is too small to tap. */

            /* Vehicle tabs + sticker row */
            .vehicle-tab { font-size: 11px; }
            .sticker-label { font-size: 11px; }
            /* input[type="text"] from vehicleRegistration.css sits at (0,1,1),
               which outranks a bare .sticker-input — the extra class raises
               this to (0,2,0) so it actually wins. */
            .sticker-edit .sticker-input { font-size: 11px; }
            .btn-delete-vehicle { font-size: 11px; }

            /* Flash messages */
            .alert-success, .alert-error { font-size: 11px; }

            /* Registration form contents */
            .form-wrapper { font-size: 11px; }
            /* Print and Download both carry an icon now, and the three of
               them have to share ONE row at 375px. Measured at 375 (277px of
               room after the 16px gutter): heading 14px + both icons at the
               stock gaps came to 291 — over by 14. The levers, all measured:
               heading 14->13 (139->129), heading gap 8->6, button gap 8->6
               and button padding 8px->6px horizontally (56+80 -> 52+76).
               129 + 6 + 52 + 76 + 6 = 269 <= 277, 8px of slack. */
            .form-wrapper .form-title-readonly {
                font-size: 13px;
                padding-bottom: 8px;
                margin-bottom: 12px;
                gap: 10px 6px;
            }
            /* Print / Download must sit ON the heading row. At 375px the
               form offers only 229px with the stock 40px side gutter — the
               heading(139) + gap(12) + the two buttons came to 357, and a
               font-size sweep alone never closed it (even 10px buttons at
               6px 8px still needed 298). So the gutter drops to 16px — 80px
               of a 375px screen was being wasted — which lifts available to
               277px. */
            .form-wrapper { padding: 32px 16px; }
            .form-wrapper .form-title-actions { gap: 6px; }
            /* (0,3,0) so it outranks the shared box-metric rule further
               down, which sets 13px / 8px 16px for these same buttons. */
            .form-wrapper .form-title-actions .btn-print-account {
                font-size: 10px;
                padding: 6px 6px;
            }
            .form-wrapper .section-title { font-size: 11px; margin: 12px 0 8px; }
            .form-wrapper .doc-panel-title { font-size: 11px; }
            .form-wrapper input[type="text"],
            .form-wrapper input[type="email"],
            .form-wrapper select {
                font-size: 11px;
                padding: 8px 10px;
            }
            .form-wrapper .float-field > label { font-size: 11px; }
            .form-wrapper .checkbox-row { font-size: 11px; margin: 12px 0 6px; }
            .form-wrapper .upload-item p,
            .form-wrapper .doc-link,
            .form-wrapper .no-docs { font-size: 11px; }
        }

        /* ── Page header: title + status badges (left) / actions (right) ──
           A 2-column grid with the action column spanning both rows keeps the
           buttons vertically centred and hard-aligned with the title block,
           instead of floating on their own line. Everything is scoped to
           .detail-head so it always beats the generic .detail-actions rules
           in admin_main.css (flex-direction: column on phones) and
           admin_verify_show.css (24px margin, centred) — flex-direction is
           re-declared deliberately because an unclaimed property still falls
           through from those lower-specificity rules. */
        /* Flex + wrap rather than a 2-column grid. With the grid, the title
           track (minmax(0, 1fr)) absorbed every pixel of squeeze while the
           action track (auto) refused to shrink below its content — so at
           intermediate widths the title collapsed to one word per line.
           Flex-wrap has no such trap: once title + buttons stop fitting side
           by side, the buttons simply move to their own row instead of
           crushing the heading. Works at any width, no breakpoints guessed. */
        .detail-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            column-gap: 16px;
            row-gap: 10px;
            padding-bottom: 14px;
            margin-bottom: 16px;
            border-bottom: 1px solid #ece4e4;
        }
        /* Grows to fill its line, so the buttons stay pinned to the right and
           the heading keeps its own full-width line when they wrap. */
        .detail-head .page-title {
            order: 0;
            flex: 1 1 auto;
            min-width: 0;
            margin: 0;
        }

        /* The photo heads the row, before the title. */
        .detail-head .account-avatar {
            order: 0;
            flex: 0 0 auto;
        }

        /* Full-basis forces badges onto their own row, below the buttons. */
        .detail-badges {
            order: 2;
            flex: 1 1 100%;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .detail-head .detail-actions {
            order: 1;
            flex: 0 0 auto;
            display: flex;
            flex-direction: row;
            flex-wrap: nowrap;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            margin: 0;
        }
        .detail-head .detail-actions .detail-delete-form {
            margin-left: 0;
            display: flex;
        }

        /* Short button labels are a phone-only fallback so the admin never
           has to guess which icon is which; laptops keep the full text. */
        .btn-label-short { display: none; }

        /* ── Action buttons: identical box metrics ────────────────────────
           Delete Account comes from admin_verify_show.css with border:none
           while Print/Documents come from this page's .btn-print-account
           with a 1.5px border — two stylesheets, two different heights.
           Pinning padding, font-size, line-height, gap and border-width
           together makes every action button on the page the same 34px,
           whether it sits in the account header or on the Vehicle
           Registration heading (verified at 375 / 700 / 1280). Delete's
           1.5px border is transparent: it exists only to reserve the space
           the outlined buttons already occupy. The .detail-head /
           .form-title-actions prefixes raise these above both base rules. */
        .detail-head .detail-actions .btn-delete-account,
        .detail-head .detail-actions .btn-print-account,
        .form-title-actions .btn-print-account {
            box-sizing: border-box;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.25;
            border-radius: 6px;
            white-space: nowrap;
        }
        .detail-head .detail-actions .btn-delete-account { border: 1.5px solid transparent; }
        .detail-head .detail-actions .btn-print-account { border: 1.5px solid #8B0000; }

        /* ── Vehicle Registration heading + its two record actions ────────
           The heading becomes a flex row so its text stays left while the
           buttons pin right (margin-left:auto). flex-wrap drops them onto
           their own line rather than squeezing the 30px title when the row
           gets tight — the same failure mode the page header had. */
        .form-title-readonly {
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

        /* ── Remove Vehicle confirmation ──────────────────────────────────
           Same overlay, box and action row as the Delete Account dialog,
           but deliberately a different accent: cream fill, dashed amber
           border, car icon and the verb "Remove". Delete Account stays
           solid maroon with fa-user-slash, so the two confirmations can
           never be mistaken for each other at a glance. Scoped to
           .modal-actions .btn-confirm-remove (0,2,0) because
           .modal-actions button (0,1,1) in admin_main.css forces
           border:none — a bare class would lose the dashed outline. */
        .modal-box--remove { border-top: 4px solid #d97706; }
        .modal-box--remove h3 { color: #92400e; }
        .modal-box--remove h3 i { color: #d97706; margin-right: 7px; }
        .modal-box--remove p strong { color: #92400e; }
        .modal-actions .btn-confirm-remove {
            background: #fffbeb;
            color: #92400e;
            border: 1.5px dashed #d97706;
        }
        .modal-actions .btn-confirm-remove:hover { background: #fef3c7; }

        @media (max-width: 640px) {
            .detail-head {
                row-gap: 10px;
                column-gap: 0;
                padding-bottom: 14px;
                margin-bottom: 14px;
            }
            /* Title -> buttons -> badges. The Delete button has to sit ON
               the title row, so the action row keeps order 1 and the badge
               row drops below it. */
            .detail-badges { order: 2; }
            .detail-head .detail-actions {
                order: 1;
                justify-content: flex-start;
                gap: 8px;
            }
            /* 375px gives 309px. At the stock values, title(232) + Delete(95)
               needs 327px and the button drops onto its own line, so the pair
               gives up ~25px: heading 17px (natural 219), button 8px 10px at
               12px (79), column gap 6px -> 219 + 6 + 79 = 304 <= 309. That
               5px of slack is deliberate: at 8px gap it was only 3px, and a
               wider font render on another handset would push the button back
               off the title row. */
            .detail-head { column-gap: 6px; }
            .detail-head .page-title { font-size: 17px; }
            .detail-head .detail-actions .btn-delete-account {
                padding: 8px 10px;
                font-size: 12px;
            }
            .detail-actions .btn-label,
            .form-title-actions .btn-label { display: none; }
            .detail-actions .btn-label-short,
            .form-title-actions .btn-label-short { display: inline; }
            .detail-actions .btn-delete-account,
            .detail-actions .btn-print-account {
                padding: 8px 12px;
                font-size: 13px;
                line-height: 1;
                white-space: nowrap;
                justify-content: center;
            }
        }

        @media print {
            .header, .sidebar, .sidebar-toggle, .sidebar-overlay,
            .breadcrumb, .detail-actions, .btn-print-account,
            .vehicle-tabs, .sticker-edit, .alert-success, .alert-error,
            .modal-overlay { display: none !important; }
            .layout { display: block; }
            .main-content, .records-panel { margin: 0; padding: 0; box-shadow: none; }
            .form-wrapper { box-shadow: none; }
        }
    </style>
</head>
<body>

    @php
        use App\Helpers\PhilippineProvinces;
        // Same rule as the verify screen: this record (an approved renewal
        // carries no identity block) over the account's earlier approved
        // applications, over the account, then '—' — never a hole.
        $data = \App\Helpers\RegistrationFormBackfill::fill($req->form_data ?? [], $user, $req);
        $sr   = $user->sr_code ?? ($data['sr_code'] ?? '—');
        $hasGuardian = ($data['own_vehicle'] ?? null) !== 'on';

        $provFields = ['full_address_province', 'guardian_address_province'];
        foreach ($provFields as $f) {
            if (!empty($data[$f])) {
                $data[$f] = PhilippineProvinces::name($data[$f]);
            }
        }

        $skipTitle = ['sr_code', 'gsuite_account', 'contact_number', 'postal_code', 'guardian_contact', 'guardian_postal_code', 'plate_number', 'own_vehicle'];
        foreach ($data as $k => $v) {
            if ($v && !in_array($k, $skipTitle)) {
                $data[$k] = ucwords(mb_strtolower($v));
            }
        }
    @endphp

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

@include('partials.admin_sidebar')

        <div class="main-content">
            <div class="records-panel">

                @include('partials.breadcrumb', ['items' => [
                    ['label' => 'Manage Accounts', 'url' => route('admin.manage_accounts')],
                    ['label' => $sr],
                ]])

                {{-- Page header: title + status badges on the left, Delete
                     Account on the right. Print / Download live down in the
                     Vehicle Registration heading instead — they describe the
                     registration, not the account. On phones it reads
                     title → badges → actions. --}}
                <div class="detail-head">
                    {{-- The student's own photo, in the header: on the account's
                         own page the admin is looking AT somebody, not at a
                         row — so the photo is bigger here than in the list. --}}
                    <span class="account-avatar account-avatar--lg">
                        @if($user->photo)
                            <img src="{{ asset('storage/' . $user->photo) }}" alt="">
                        @else
                            {{ \Illuminate\Support\Str::of((string) ($user->name ?? '?'))->trim()->substr(0, 1)->upper() }}
                        @endif
                    </span>

                    <h2 class="page-title">Account Detail — {{ $sr }}</h2>

                    <div class="detail-badges">
                        <span class="detail-badge">Status: <strong>{{ $user->is_active ? 'Active' : 'Inactive' }}</strong></span>
                        <span class="detail-badge">Type: <strong id="accountTypeBadge">Registration</strong></span>
                        {{-- The time lives in its own span so phones can drop it
                             (.badge-time) and still fit all three badges on one
                             row; laptops keep the full timestamp. --}}
                        <span class="detail-badge">Registered: <strong id="vehicleRegisteredDate"><span class="badge-date">{{ ($vehicle->created_at ?? $user->created_at)?->format('m/d/Y') }}</span><span class="badge-time">{{ ($vehicle->created_at ?? $user->created_at)?->format(' h:i:s A') }}</span></strong></span>
                    </div>

                    <div class="detail-actions">
                        <form method="POST" action="{{ route('admin.manage_accounts.destroy', $user) }}" class="detail-delete-form" id="deleteAccountForm">
                            @csrf
                            @method('DELETE')
                            <button type="button" class="btn-delete-account" onclick="openDeleteModal()" title="Delete the whole account and ALL of its records"><i class="fa-solid fa-user-slash"></i><span class="btn-label">Delete Account</span><span class="btn-label-short">Delete</span></button>
                        </form>
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert-error">{{ session('error') }}</div>
                @endif

                @if($vehicles->count() > 1)
                <div class="vehicle-tabs">
                    @foreach($vehicles as $i => $v)
                        <button type="button" class="vehicle-tab {{ $i === 0 ? 'active' : '' }}" data-vehicle-id="{{ $v->id }}" onclick="switchVehicle({{ $v->id }}, {{ $i }})">
                            Vehicle {{ $i + 1 }}
                        </button>
                    @endforeach
                </div>
                @endif

                <div class="sticker-edit">
                    <span class="sticker-label">Sticker Number:</span>
                    <form method="POST" action="{{ route('admin.manage_accounts.sticker', $user) }}" class="sticker-form">
                        @csrf
                        <input type="hidden" name="vehicle_id" id="stickerVehicleId" value="{{ $vehicle->id ?? '' }}">
                        <input type="text" name="sticker_number" id="stickerInput" value="{{ $vehicle->sticker_number ?? '—' }}" class="sticker-input" required>
                        <button type="submit" class="sticker-save"><i class="fa-solid fa-floppy-disk"></i></button>
                    </form>

                    {{-- Per-vehicle delete — only rendered when the student has
                         2+ vehicles (an account must keep at least one). The
                         action URL is rewritten by switchVehicle() as the admin
                         moves between Vehicle tabs. --}}
                    @if($vehicles->count() > 1)
                    <form method="POST"
                          action="{{ route('admin.manage_accounts.destroy_vehicle', [$user, $vehicles->first()]) }}"
                          class="vehicle-delete-form" id="vehicleDeleteForm"
                          data-base="{{ url('/admin/accounts/' . $user->id . '/vehicles') }}">
                        @csrf
                        @method('DELETE')
                        <button type="button" class="btn-delete-vehicle" onclick="confirmVehicleDelete()" title="Remove this ONE vehicle only — the account and its records stay">
                            <i class="fa-solid fa-car-side"></i><span class="btn-label">Remove Vehicle</span>
                        </button>
                    </form>
                    @endif
                </div>

                <div class="form-wrapper">
                    <h1 class="form-title-readonly">
                        Vehicle Registration
                        {{-- Print and Download both describe THIS registration
                             form, not the account, so they hang off the section
                             heading; the account header keeps Delete Account
                             alone. Print opens it inline for the print dialog,
                             Download saves the same PDF as a file. --}}
                        {{-- Print and Download both describe the vehicle on the
                             tab the admin is on: switchVehicle() appends
                             ?vehicle= so the PDF holds that one vehicle, and
                             without it the account's first is used. --}}
                        <span class="form-title-actions">
                            <a href="{{ route('admin.manage_accounts.print', $user) }}" data-base="{{ route('admin.manage_accounts.print', $user) }}" id="printFormLink" data-print-pdf target="_blank" class="btn-print-account" title="Print the vehicle registration form"><i class="fa-solid fa-print"></i><span class="btn-label">Print</span><span class="btn-label-short">Print</span></a>
                            <a href="{{ route('admin.manage_accounts.download', $user) }}" data-base="{{ route('admin.manage_accounts.download', $user) }}" id="downloadFormLink" class="btn-print-account" title="Download the vehicle registration form"><i class="fa-solid fa-download"></i><span class="btn-label">Download</span><span class="btn-label-short">Download</span></a>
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
                    <div class="row row-2">
                        <div class="float-field"><input type="text" id="vehiclePlate" value="{{ $vehicle->plate_number ?? '—' }}" readonly placeholder=" "><label>Plate Number</label></div>
                        <div class="float-field"><input type="text" id="vehicleColor" value="{{ $vehicle->color ?? '—' }}" readonly placeholder=" "><label>Color</label></div>
                    </div>

                    <div class="row row-2">
                        <div class="float-field"><input type="text" id="vehicleModel" value="{{ $vehicle->model ?? '—' }}" readonly placeholder=" "><label>Make / Model</label></div>
                        <div class="float-field"><input type="text" id="vehicleType" value="{{ $vehicle->vehicle_type ?? '—' }}" readonly placeholder=" "><label>Vehicle Type</label></div>
                    </div>

                    @if($vehicles->count() > 1)
                    @php
                        $vData = $vehicles->map(function ($v) {
                            return [
                                'id' => $v->id,
                                'sticker' => $v->sticker_number ?? '—',
                                'plate' => $v->plate_number ?? '—',
                                'color' => $v->color ?? '—',
                                'model' => $v->model ?? '—',
                                'type' => $v->vehicle_type ?? '—',
                                'registered' => $v->created_at?->format('m/d/Y h:i:s A') ?? '—',
                                'registered_date' => $v->created_at?->format('m/d/Y') ?? '—',
                                'registered_time' => $v->created_at?->format('h:i:s A') ?? '—',
                            ];
                        });
                    @endphp
                    <script>
                        var adminVehicles = @json($vData);
                        function switchVehicle(vehicleId, index) {
                            document.querySelectorAll('.vehicle-tab').forEach(function(t) {
                                t.classList.toggle('active', parseInt(t.dataset.vehicleId) === vehicleId);
                            });
                            var v = adminVehicles.find(function(x) { return x.id === vehicleId; });
                            if (!v) return;
                            // Print and Download follow the tab: both hand the
                            // server THIS vehicle, which fills one column of
                            // Form 1 (VEHICLE 1 for the first, Optional for the
                            // rest) and leaves Form 2 alone.
                            ['printFormLink', 'downloadFormLink'].forEach(function(id) {
                                var a = document.getElementById(id);
                                if (a) a.href = a.dataset.base + '?vehicle=' + v.id;
                            });
                            document.getElementById('stickerInput').value = v.sticker;
                            document.getElementById('stickerVehicleId').value = v.id;
                            document.getElementById('vehiclePlate').value = v.plate;
                            document.getElementById('vehicleColor').value = v.color;
                            document.getElementById('vehicleModel').value = v.model;
                            document.getElementById('vehicleType').value = v.type;
                            var badge = document.getElementById('accountTypeBadge');
                            if (badge) badge.textContent = index === 0 ? 'Registration' : 'Additional Vehicle';
                            // Keeps the .badge-date / .badge-time split intact so
                            // phones can still hide the time via CSS.
                            var regDate = document.getElementById('vehicleRegisteredDate');
                            if (regDate) {
                                var dEl = regDate.querySelector('.badge-date');
                                var tEl = regDate.querySelector('.badge-time');
                                if (dEl && tEl && v.registered_date) {
                                    dEl.textContent = v.registered_date;
                                    tEl.textContent = ' ' + v.registered_time;
                                } else {
                                    regDate.textContent = v.registered;
                                }
                            }
                            // Point the per-vehicle delete form at the tab we are on.
                            var delForm = document.getElementById('vehicleDeleteForm');
                            if (delForm) delForm.action = delForm.dataset.base + '/' + v.id;
                        }

                        // Removes only the vehicle shown above — the account,
                        // its documents and its entry history all stay. Opens
                        // the styled modal instead of the browser's native
                        // confirm(); the plate is read at click time so the
                        // dialog always names the vehicle on screen.
                        function confirmVehicleDelete() {
                            var form = document.getElementById('vehicleDeleteForm');
                            if (!form) return;
                            var plateEl = document.getElementById('vehiclePlate');
                            var plate = plateEl ? plateEl.value.trim() : '';
                            var slot = document.getElementById('vehicleDeletePlate');
                            if (slot) {
                                slot.textContent = (plate && plate !== '—') ? '(' + plate + ')' : '';
                            }
                            var modal = document.getElementById('vehicleDeleteModal');
                            if (modal) modal.classList.add('active');
                        }
                    </script>
                    @endif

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

                </div>

            </div>
        </div>

    </div>

    {{-- Delete Account Confirmation Modal --}}
    <div class="modal-overlay" id="deleteModal">
        <div class="modal-box">
            <h3>Delete Account</h3>
            <p>Delete this account and ALL related records (entry logs, vehicles, registration requests)? This cannot be undone.</p>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeDeleteModal()">Cancel</button>
                <button type="button" class="btn-confirm-unflag" onclick="submitDelete()">Confirm</button>
            </div>
        </div>
    </div>

    {{-- Remove Vehicle Confirmation Modal — same dialog structure as Delete
         Account, but cream + dashed amber + car icon + the verb "Remove" so
         the two confirmations stay unmistakably different. --}}
    @if($vehicles->count() > 1)
    <div class="modal-overlay" id="vehicleDeleteModal">
        <div class="modal-box modal-box--remove">
            <h3><i class="fa-solid fa-car-side"></i>Remove Vehicle</h3>
            <p>
                Remove this vehicle <strong id="vehicleDeletePlate"></strong>?
                <br><br>
                <strong>ONLY</strong> this vehicle is removed. The account, its
                documents and its entry history all stay.
                <br><br>
                This is <strong>not</strong> “Delete Account” — that is a
                separate button in the header above.
            </p>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeVehicleDeleteModal()">Cancel</button>
                <button type="button" class="btn-confirm-remove" onclick="submitVehicleDelete()">Remove Vehicle</button>
            </div>
        </div>
    </div>
    @endif

    <script>
        function updateDateTime() {
            const now = new Date();
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'numeric', day: 'numeric' };
            document.getElementById('date').textContent = now.toLocaleDateString('en-US', dateOptions);
            document.getElementById('time').textContent = now.toLocaleTimeString('en-US');
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);

        function openDeleteModal() {
            document.getElementById('deleteModal').classList.add('active');
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
        }

        function submitDelete() {
            document.getElementById('deleteAccountForm').submit();
        }

        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) closeDeleteModal();
        });

        // Remove Vehicle dialog — same backdrop-to-dismiss behaviour as the
        // Delete Account modal. Guarded because it only renders on accounts
        // that own 2+ vehicles.
        function closeVehicleDeleteModal() {
            var m = document.getElementById('vehicleDeleteModal');
            if (m) m.classList.remove('active');
        }

        function submitVehicleDelete() {
            var f = document.getElementById('vehicleDeleteForm');
            closeVehicleDeleteModal();
            if (f) f.submit();
        }

        var vehicleDeleteModal = document.getElementById('vehicleDeleteModal');
        if (vehicleDeleteModal) {
            vehicleDeleteModal.addEventListener('click', function (e) {
                if (e.target === this) closeVehicleDeleteModal();
            });
        }
    </script>

    @include('partials.print_pdf')

</body>
</html>
