{{--
    ADMIN PAGE: The GUEST SLOTS management — where a guest is assigned to a slot (becomes OCCUPIED), reset to EMPTY, deactivated, and the QRs are printed.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Temporary QR Code</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css', 'resources/js/live_search.js'])
    @vite(['resources/css/header_sidebar.css'])
    @vite(['resources/css/temp_qrcode.css'])
</head>
<body>

    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <div class="logo">
                <img src="{{ Vite::asset('resources/assets/logo.png') }}" alt="BatStateU Logo">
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
                <div class="user-name">
                    Hello<br>
                    <strong>{{ auth('admin')->user()->name ?? 'Admin' }}!</strong>
                </div>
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

            <h2 class="page-title">Generate QR Code for Guest</h2>

            <!-- Top Section: Form + QR Preview -->
            <div class="top-section">

                <!-- Guest Information Form -->
                <div class="card guest-form-card">
                    <form method="POST" action="{{ route('admin.temp_qrcode.assign') }}" id="assignForm">
                        @csrf
                        <input type="hidden" name="slot_id" id="selectedSlotId">

                        <p class="card-label">Guest Information</p>

                        {{-- First and last name sit side by side on one row --}}
                        <div class="name-row">
                            <div class="name-field">
                                <label class="field-label" for="guestFirstName">First Name</label>
                                <input
                                    type="text"
                                    id="guestFirstName"
                                    name="first_name"
                                    class="guest-input @error('first_name') is-invalid @enderror"
                                    placeholder="First name"
                                    value="{{ old('first_name', session('assigned_first_name', '')) }}"
                                    data-titlecase
                                    oninput="this.value=this.value.replace(/[^a-zA-Z\s]/g, '')"
                                    required
                                >
                                @error('first_name')
                                    <p class="error-msg">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="name-field">
                                <label class="field-label" for="guestLastName">Last Name</label>
                                <input
                                    type="text"
                                    id="guestLastName"
                                    name="last_name"
                                    class="guest-input @error('last_name') is-invalid @enderror"
                                    placeholder="Last name"
                                    value="{{ old('last_name', session('assigned_last_name', '')) }}"
                                    data-titlecase
                                    oninput="this.value=this.value.replace(/[^a-zA-Z\s]/g, '')"
                                    required
                                >
                                @error('last_name')
                                    <p class="error-msg">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- The visitor's vehicle — same field design as the
                             name fields above it. Required exactly like the
                             name: the guard matches this plate against the
                             vehicle at the gate, so a pass without one is useless. --}}
                        <label class="field-label" for="guestPlate">Vehicle Plate Number</label>
                        <input
                            type="text"
                            id="guestPlate"
                            name="plate_number"
                            class="guest-input @error('plate_number') is-invalid @enderror"
                            placeholder="Enter vehicle plate number"
                            value="{{ strtoupper(old('plate_number', session('assigned_plate', ''))) }}"
                            {{-- A plate is 6 to 7 characters. Separators such as
                                 the space in "ABC 1234" are dropped as they are typed. --}}
                            oninput="this.value=this.value.replace(/[^a-z0-9]/gi, '').slice(0, 7).toUpperCase()"
                            required
                        >
                        @error('plate_number')
                            <p class="error-msg">{{ $message }}</p>
                        @enderror

                        @error('slot_id')
                            <p class="error-msg">{{ $message }}</p>
                        @enderror

                        <button type="submit" class="btn-assign">
                            Assign to Selected Slot
                        </button>
                    </form>

                    <div id="selectedSlotInfo" class="selected-slot-info">
                        Selected: <span id="selectedSlotCode"></span>
                    </div>

                    @if(session('assigned_slot'))
                        <p class="assigned-msg">Assigned to {{ session('assigned_slot') }}</p>
                    @endif
                    @if(session('error'))
                        <p class="error-msg">{{ session('error') }}</p>
                    @endif
                </div>

                <!-- QR Code Preview -->
                <div class="card qr-preview-card">
                    <p class="card-label">Temporary QR Code Preview</p>
                    <div class="qr-box" id="qrBox">
                        <!-- Both branches must render the SAME four nodes: the
                             selection script looks them up by id. The assigned
                             branch used to hand it neither a label nor a
                             placeholder, so the next slot click threw half way
                             through and the previous slot stayed on screen. -->
                        @if(session('assigned_qr'))
                            <div class="qr-placeholder" id="qrPlaceholder" style="display:none">
                                <i class="fa-solid fa-qrcode"></i>
                            </div>
                            <img src="{{ session('assigned_qr') }}" alt="QR Code" class="qr-image" id="previewQrImg">
                            <p class="qr-slot-label" id="previewSlotLabel">{{ session('assigned_slot') }}</p>
                            <button type="button" class="btn-print" id="previewPrintBtn" onclick="printQR()">Print</button>
                        @else
                            <div class="qr-placeholder" id="qrPlaceholder">
                                <i class="fa-solid fa-qrcode"></i>
                            </div>
                            <img src="" alt="QR Code" class="qr-image" id="previewQrImg" style="display:none">
                            <p class="qr-slot-label" id="previewSlotLabel" style="display:none"></p>
                            <button type="button" class="btn-print" id="previewPrintBtn" onclick="printQR()" style="display:none">Print</button>
                        @endif
                    </div>
                </div>

            </div>

            <!-- Search Bar -->
            <form method="GET" action="{{ route('admin.temp_qrcode') }}" class="filters-row list-toolbar">
                <div class="filters-left">
                    <div class="search-wrapper">
                        <input type="text" name="search" placeholder="Search" value="{{ request('search') }}" class="live-search-input">
                    </div>
                    <button type="submit" class="btn-search btn-search--icon" title="Search" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>

                <div class="filters-right">
                    <a href="{{ route('admin.temp_qrcode.print_all') }}" data-print-pdf target="_blank" class="btn-print-all">
                        <i class="fa-solid fa-print"></i> Print All QR Codes
                    </a>
                </div>
            </form>

            <!-- Table. The whole block is one region the live search
                 repaints as the reader types — the rows follow the box
                 with no page reload. -->
            <div class="table-wrapper" id="qr-slots-table" data-refresh>
                <div class="table-scroll">
                <table class="qr-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Guest Name</th>
                            <th>Vehicle Plate Number</th>
                            <th>Generated QR Code</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($slots as $slot)
                        <tr class="slot-row" data-slot-id="{{ $slot->id }}" data-slot-code="{{ $slot->slot_code }}" data-status="{{ $slot->status }}" data-guest-name="{{ $slot->guest_name ?? '' }}" data-plate-number="{{ $slot->plate_number ?? '' }}" data-qr-src="{{ $slot->qr_code ? 'data:image/svg+xml;base64,' . base64_encode($slot->qr_code) : '' }}">
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $slot->guest_name ?? '' }}</td>
                            <td>{{ $slot->plate_number ?? '' }}</td>
                            <td>{{ $slot->slot_code }}</td>
                            <td>
                                @if($slot->status === 'OCCUPIED')
                                    <span class="badge badge-occupied">OCCUPIED</span>
                                @elseif($slot->status === 'DEACTIVATED')
                                    <span class="badge badge-deactivated">DEACTIVATED</span>
                                @else
                                    <span class="badge badge-empty">EMPTY</span>
                                @endif
                            </td>
                            <td>
                                @if($slot->status === 'OCCUPIED')
                                    <div class="action-btns">
                                        <form method="POST" action="{{ route('admin.temp_qrcode.deactivate', $slot->id) }}" style="display:inline">
                                            @csrf
                                            <button type="button" class="btn-deactivate" data-action="deactivate" data-slot-code="{{ $slot->slot_code }}" data-guest-name="{{ addslashes($slot->guest_name) }}" onclick="showModalFromData(this)">Deactivate</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.temp_qrcode.delete', $slot->id) }}" style="display:inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn-return" data-action="return" data-slot-code="{{ $slot->slot_code }}" data-guest-name="{{ addslashes($slot->guest_name) }}" onclick="showModalFromData(this)">Return</button>
                                        </form>
                                    </div>
                                @elseif($slot->status === 'DEACTIVATED')
                                    <div class="action-btns">
                                        <form method="POST" action="{{ route('admin.temp_qrcode.reactivate', $slot->id) }}" style="display:inline">
                                            @csrf
                                            <button type="button" class="btn-activate" data-action="activate" data-slot-code="{{ $slot->slot_code }}" data-guest-name="{{ addslashes($slot->guest_name) }}" onclick="showModalFromData(this)">Activate</button>
                                        </form>
                                    </div>
                                @else
                                    {{-- EMPTY, so there is nothing to deactivate or return yet: the one
                                         thing an empty slot is for is getting a guest. The click bubbles
                                         up to the row handler, which selects the slot exactly as clicking
                                         the row would, and then the caret lands in the guest-name box
                                         above. The DELETE that used to sit here only cleared a slot that
                                         was already clear — a button that did nothing, which is why it
                                         was taken out. --}}
                                    <div class="action-btns">
                                        <button type="button" class="btn-select" onclick="document.getElementById('guestFirstName').focus()">Assign</button>
                                    </div>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="empty-row">No records found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>

                </div>

            </div>
            </div>
        </div>

    <!-- Confirmation Modal -->
    <div class="modal-overlay" id="confirmModal">
        <div class="modal-box">
            <div class="modal-icon" id="modalIcon"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <h3 class="modal-title" id="modalTitle">Confirm Action</h3>
            <p class="modal-text" id="modalText"></p>
            <p class="modal-subtext" id="modalSubtext"></p>
            <div class="modal-actions">
                <button type="button" class="modal-btn modal-btn-cancel" onclick="closeModal()">Cancel</button>
                <button type="button" class="modal-btn modal-btn-confirm" id="modalConfirmBtn">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Assignment nudge popup — the SAME box as the confirm modal above,
         but with a single OK. The assign flow used the browser's native
         alert(), which looked nothing like the rest of the panel. -->
    <div class="modal-overlay" id="alertModal">
        <div class="modal-box">
            <div class="modal-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <h3 class="modal-title" id="alertModalTitle">Assign Guest</h3>
            <p class="modal-text" id="alertModalText"></p>
            <div class="modal-actions">
                <button type="button" class="modal-btn modal-btn-confirm" onclick="closeAlertModal()">OK</button>
            </div>
        </div>
    </div>

    @include('partials.admin_reset_filters')

    <script>
        function updateDateTime() {
            const now = new Date();
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'numeric', day: 'numeric' };
            document.getElementById('date').textContent = now.toLocaleDateString('en-US', dateOptions);
            document.getElementById('time').textContent = now.toLocaleTimeString('en-US');
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);


        function printQR() {
            const qrImg = document.getElementById('previewQrImg');
            const slotLabel = document.getElementById('previewSlotLabel')?.textContent || '';
            if (!qrImg || !qrImg.src) return;
            const win = window.open('', '_blank');
            win.document.write(`
                <html><head><title>Print QR</title>
                <style>
                    body { text-align:center; padding:40px; font-family:Arial,sans-serif; }
                    img { width:200px; height:200px; }
                    .qr-label { font-size:16px; font-weight:bold; margin-top:10px; }
                </style>
                </head>
                <body>
                    <img src="${qrImg.src}">
                    <p class="qr-label">${slotLabel}</p>
                </body></html>
            `);
            win.document.close();
            win.print();
        }

        let selectedSlotId = null;

        // ONE delegated listener rather than one per row. The live search
        // repaints the table region as the reader types, and per-row
        // bindings would leave the freshly swapped rows dead until a
        // reload — a selection that silently stopped working mid-search
        // is worse than no listener at all.
        document.addEventListener('click', function(e) {
            const row = e.target.closest('.slot-row');
            if (!row) return;
            if (e.target.closest('form') || e.target.closest('.btn-delete')) return;

            document.querySelectorAll('.slot-row').forEach(r => r.classList.remove('selected-row'));
            row.classList.add('selected-row');

            var flashMsgs = document.querySelectorAll('.assigned-msg, .error-msg');
            flashMsgs.forEach(function(el) { el.style.display = 'none'; });

            const slotId = row.dataset.slotId;
            const slotCode = row.dataset.slotCode;
            const status = row.dataset.status;
            const guestName = row.dataset.guestName || '';
            const plateNumber = row.dataset.plateNumber || '';
            const qrSrc = row.dataset.qrSrc;

                selectedSlotId = slotId;
                document.getElementById('selectedSlotId').value = slotId;
                document.getElementById('selectedSlotCode').textContent = slotCode;
                document.getElementById('selectedSlotInfo').style.display = 'block';

                const firstNameInput = document.getElementById('guestFirstName');
                const lastNameInput  = document.getElementById('guestLastName');
                const plateInput = document.getElementById('guestPlate');
                const assignBtn = document.querySelector('.btn-assign');

                // Split the stored "first last" into the two inputs.
                const nameParts = guestName.trim().split(/\s+/);
                const firstName = nameParts[0] || '';
                const lastName  = nameParts.slice(1).join(' ') || '';

                if (status === 'OCCUPIED') {
                    firstNameInput.value = firstName;
                    firstNameInput.readOnly = true;
                    lastNameInput.value  = lastName;
                    lastNameInput.readOnly  = true;
                    // The assigned plate rides along locked, exactly like the
                    // name — a slot's vehicle is edited by returning the slot
                    // and assigning it afresh.
                    if (plateInput) { plateInput.value = plateNumber; plateInput.readOnly = true; }
                    assignBtn.textContent = 'Assigned';
                    assignBtn.disabled = true;
                    assignBtn.classList.add('is-assigned');
                } else {
                    firstNameInput.value = '';
                    firstNameInput.readOnly = false;
                    lastNameInput.value  = '';
                    lastNameInput.readOnly  = false;
                    if (plateInput) { plateInput.value = ''; plateInput.readOnly = false; }
                    assignBtn.textContent = 'Assign to Selected Slot';
                    assignBtn.disabled = false;
                    assignBtn.classList.remove('is-assigned');
                }

                const placeholder = document.getElementById('qrPlaceholder');
                const img = document.getElementById('previewQrImg');
                const label = document.getElementById('previewSlotLabel');
                const printBtn = document.getElementById('previewPrintBtn');

                // Move the whole preview over to the clicked slot. Each lookup
                // is guarded: one missing node used to throw here, which is how
                // the previous slot's QR and label survived the next selection.
                if (qrSrc) {
                    if (placeholder) placeholder.style.display = 'none';
                    if (img) { img.src = qrSrc; img.style.display = 'block'; }
                    if (label) { label.textContent = slotCode; label.style.display = 'block'; }
                    if (printBtn) printBtn.style.display = '';
                } else {
                    if (img) { img.src = ''; img.style.display = 'none'; }
                    if (label) { label.style.display = 'none'; }
                    if (printBtn) printBtn.style.display = 'none';
                    if (placeholder) placeholder.style.display = 'flex';
                }
        });

        // The assign nudges — a styled popup instead of the browser's
        // native alert(), same box as the confirm modal (single OK).
        function showAlertModal(title, message) {
            document.getElementById('alertModalTitle').textContent = title;
            document.getElementById('alertModalText').textContent = message;
            document.getElementById('alertModal').classList.add('modal-show');
        }
        function closeAlertModal() {
            document.getElementById('alertModal').classList.remove('modal-show');
        }
        // Clicking the dark overlay dismisses it, like the confirm modal.
        document.getElementById('alertModal').addEventListener('click', function(e) {
            if (e.target === this) closeAlertModal();
        });

        document.getElementById('assignForm').addEventListener('submit', function(e) {
            const firstName = document.getElementById('guestFirstName').value.trim();
            const lastName  = document.getElementById('guestLastName').value.trim();
            if (!selectedSlotId) {
                e.preventDefault();
                showAlertModal('No Slot Selected', 'Please select a slot from the table first.');
                return;
            }
            if (!firstName || !lastName) {
                e.preventDefault();
                showAlertModal('Missing Guest Name', 'Please fill out both the guest first name and last name.');
                return;
            }
        });

        var modalForm = null;
        function showModal(action, slotCode, guestName, form) {
            modalForm = form;
            var title, text, subtext, btnText;
            if (action === 'deactivate') {
                title = 'Deactivate QR Code';
                text = 'Are you sure you want to deactivate the QR code for <strong>' + slotCode + '</strong> (' + (guestName || '—') + ')?';
                subtext = 'The QR code will no longer work for entry.';
                btnText = 'Deactivate';
            } else if (action === 'activate') {
                title = 'Activate QR Code';
                text = 'Are you sure you want to reactivate the QR code for <strong>' + slotCode + '</strong> (' + (guestName || '—') + ')?';
                subtext = 'The QR code will work for entry again.';
                btnText = 'Activate';
            } else {
                title = 'Return Slot';
                text = 'Are you sure you want to return slot <strong>' + slotCode + '</strong> (' + (guestName || '—') + ')?';
                subtext = 'The guest QR will be cleared and the slot will become empty.';
                btnText = 'Return';
            }
            document.getElementById('modalTitle').textContent = title;
            document.getElementById('modalText').innerHTML = text;
            document.getElementById('modalSubtext').textContent = subtext;
            document.getElementById('modalConfirmBtn').textContent = btnText;
            document.getElementById('confirmModal').classList.add('modal-show');
        }

        function showModalFromData(btn) {
            var action = btn.getAttribute('data-action');
            var slotCode = btn.getAttribute('data-slot-code');
            var guestName = btn.getAttribute('data-guest-name') || '—';
            showModal(action, slotCode, guestName, btn.form);
        }
        function closeModal() {
            document.getElementById('confirmModal').classList.remove('modal-show');
            modalForm = null;
        }
        document.getElementById('modalConfirmBtn').addEventListener('click', function() {
            if (modalForm) modalForm.submit();
        });
        document.getElementById('confirmModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
    // Keep the "Selected slot info" box in sync with the QR preview after a
    // reload (e.g. right after Assign), so it always mirrors the QR slot label.
    @if(session('assigned_slot'))
        var assignedCode = @json(session('assigned_slot'));
        var infoBox = document.getElementById('selectedSlotInfo');
        var infoCode = document.getElementById('selectedSlotCode');
        if (infoBox && infoCode) {
            infoCode.textContent = assignedCode;
            infoBox.style.display = 'block';
        }
    @endif
    // Guest names are typed on the spot, often one-handed. Capitalise each
    // word as it is entered so the admin never has to hold Shift (the same
    // rule the student forms use), keeping the caret where it was.
    function toTitleCase(str) {
        return str.replace(/\w\S*/g, (txt) => txt.charAt(0).toUpperCase() + txt.slice(1).toLowerCase());
    }

    document.querySelectorAll('input[data-titlecase]').forEach((input) => {
        input.addEventListener('input', function () {
            const start = this.selectionStart;
            const end = this.selectionEnd;
            this.value = toTitleCase(this.value);
            this.setSelectionRange(start, end);
        });
    });
    </script>

    @include('partials.print_pdf')
    @include('partials.live_refresh')

</body>
</html>
