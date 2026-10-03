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
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css', 'resources/css/vehicleRegistration.css', 'resources/css/admin_verify_show.css'])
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

        /* Keeps Delete / Print / Documents (ZIP) side by side in one row. */
        .detail-actions {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }
        .detail-actions .detail-delete-form { margin-left: 0; }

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
        $data = $req->form_data ?? [];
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
                <h1>Batangas State University</h1>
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

                <nav class="breadcrumb">
                    <a href="{{ route('admin.manage_accounts') }}">Manage Accounts</a>
                    <span class="breadcrumb-sep">/</span>
                    <span>{{ $sr }}</span>
                </nav>

                <h2 class="page-title">Account Detail — {{ $sr }}</h2>

                <div class="detail-info">
                    <span class="detail-badge">Status: <strong>{{ $user->is_active ? 'Active' : 'Inactive' }}</strong></span>
                    <span class="detail-badge">Type: <strong id="accountTypeBadge">Registration</strong></span>
                    <span class="detail-badge">Registered: <strong id="vehicleRegisteredDate">{{ ($vehicle->created_at ?? $user->created_at)?->format('m/d/Y h:i:s A') }}</strong></span>

                    <div class="detail-actions">
                        <form method="POST" action="{{ route('admin.manage_accounts.destroy', $user) }}" class="detail-delete-form" id="deleteAccountForm">
                            @csrf
                            @method('DELETE')
                            <button type="button" class="btn-delete-account" onclick="openDeleteModal()"><i class="fa-solid fa-trash-can"></i> Delete Account</button>
                        </form>
                        <a href="{{ route('admin.manage_accounts.print', $user) }}" target="_blank" class="btn-print-account"><i class="fa-solid fa-print"></i> Print</a>
                        <a href="{{ route('admin.manage_accounts.documents_zip', $user) }}" class="btn-print-account"><i class="fa-solid fa-file-zipper"></i> Documents (ZIP)</a>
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
                </div>

                <div class="form-wrapper">
                    <h1 class="form-title-readonly">Vehicle Registration</h1>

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
                            document.getElementById('stickerInput').value = v.sticker;
                            document.getElementById('stickerVehicleId').value = v.id;
                            document.getElementById('vehiclePlate').value = v.plate;
                            document.getElementById('vehicleColor').value = v.color;
                            document.getElementById('vehicleModel').value = v.model;
                            document.getElementById('vehicleType').value = v.type;
                            var badge = document.getElementById('accountTypeBadge');
                            if (badge) badge.textContent = index === 0 ? 'Registration' : 'Additional Vehicle';
                            var regDate = document.getElementById('vehicleRegisteredDate');
                            if (regDate) regDate.textContent = v.registered;
                        }
                    </script>
                    @endif

                    <h2 class="section-title section-title--docs">Submitted Documents</h2>

                    @php
                        function docIcon($ext) {
                            if (in_array($ext, ['pdf'])) return '<i class="fa-solid fa-file-pdf"></i>';
                            if (in_array($ext, ['jpg','jpeg','png'])) return '<i class="fa-solid fa-file-image"></i>';
                            return '<i class="fa-solid fa-file"></i>';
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
    </script>

</body>
</html>
