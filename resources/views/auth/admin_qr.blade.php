<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Temporary QR Code</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css'])
    @vite(['resources/css/header_sidebar.css'])
    @vite(['resources/css/temp_qrcode.css'])
</head>
<body>

    <!-- Header -->
    <div class="header">
        <div class="logo">
            <img src="{{ Vite::asset('resources/assets/logo.png') }}" alt="BatStateU Logo">
        </div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <p>Logging Automation for Gate-entry Acquisition System | Admin Panel</p>
        </div>
        <div class="header-right">
            @include('partials.admin_sidebar_toggle')
            <div class="datetime">
                <span id="date"></span><br>
                <span id="time"></span>
            </div>
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fa-solid fa-circle-user"></i>
                </div>
                <div>
                    Hello<br>
                    <strong>Admin!</strong>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>

    <div class="layout">

        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-top">
                <div class="sidebar-group-label">Reports</div>
                <ul>
                    <li><a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-chart-simple"></i><span>Monthly Summary</span></a></li>
                </ul>

                <div class="sidebar-divider"></div>
                <div class="sidebar-group-label">Records</div>
                <ul>
                    <li><a href="{{ route('admin.manage_records') }}"><i class="fa-solid fa-address-card"></i><span>Manage Records</span></a></li>
                    <li><a href="{{ route('admin.flagged_entries') }}"><i class="fa-solid fa-flag"></i><span>Flagged Entries</span></a></li>
                    <li><a href="{{ route('admin.verify_document') }}"><i class="fa-solid fa-file-circle-check"></i><span>Verify Document</span></a></li>
                </ul>

                <div class="sidebar-divider"></div>
                <div class="sidebar-group-label">Accounts</div>
                <ul>
                    <li><a href="{{ route('admin.manage_accounts') }}"><i class="fa-solid fa-users"></i><span>Manage Account</span></a></li>
                </ul>

                <div class="sidebar-divider"></div>
                <div class="sidebar-group-label">System</div>
                <ul>
                    <li class="active"><a href="{{ route('admin.temp_qrcode') }}"><i class="fa-solid fa-qrcode"></i><span>Temporary QR Code</span></a></li>
                    <li><a href="{{ route('admin.captured_frames') }}"><i class="fa-solid fa-camera"></i><span>Captured Frames</span></a></li>
                </ul>
            </div>

            <div class="sidebar-bottom">
                <div class="sidebar-divider"></div>
                <ul>
                    <li><a href="{{ route('admin.update_password') }}">
                        <i class="fa-solid fa-key"></i><span>Update Password</span>
                    </a></li>
                </ul>
            </div>
        </div>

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

                        <label class="field-label" for="guestName">Guest Full Name</label>
                        <input
                            type="text"
                            id="guestName"
                            name="guest_name"
                            class="guest-input @error('guest_name') is-invalid @enderror"
                            placeholder="Enter guest full name"
                            value="{{ old('guest_name', session('assigned_name', '')) }}"
                            required
                        >
                        @error('guest_name')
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
                        @if(session('assigned_qr'))
                            <img src="{{ session('assigned_qr') }}" alt="QR Code" class="qr-image" id="previewQrImg">
                            <p class="qr-slot-label">{{ session('assigned_slot') }}</p>
                            <p class="qr-url" id="previewUrlLabel">{{ session('guest_qr_url') }}</p>
                            <button class="btn-print" onclick="printQR()">Print</button>
                        @else
                            <div class="qr-placeholder" id="qrPlaceholder">
                                <i class="fa-solid fa-qrcode"></i>
                            </div>
                            <img src="" alt="QR Code" class="qr-image is-hidden" id="previewQrImg">
                            <p class="qr-slot-label is-hidden" id="previewSlotLabel"></p>
                            <p class="qr-url is-hidden" id="previewUrlLabel"></p>
                        @endif
                    </div>
                </div>

            </div>

            <!-- Search Bar -->
            <form method="GET" action="{{ route('admin.temp_qrcode') }}" class="filters-row">
                <div class="filters-left">
                    <div class="search-wrapper">
                        <input type="text" name="search" placeholder="Search" value="{{ request('search') }}">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </div>
                    <button type="submit" class="btn-search">Search</button>
                </div>
            </form>

            <!-- Table -->
            <div class="table-wrapper">
                <table class="qr-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Guest Name</th>
                            <th>Generated QR Code</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($slots as $slot)
                        <tr class="slot-row" data-slot-id="{{ $slot->id }}" data-slot-code="{{ $slot->slot_code }}" data-status="{{ $slot->status }}">
                            <td>{{ $loop->iteration + ($slots->currentPage() - 1) * $slots->perPage() }}</td>
                            <td>{{ $slot->guest_name ?? '' }}</td>
                            <td>{{ $slot->slot_code }}</td>
                            <td>
                                @if($slot->status === 'OCCUPIED')
                                    <span class="badge badge-occupied">OCCUPIED</span>
                                @else
                                    <span class="badge badge-empty">EMPTY</span>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.temp_qrcode.delete', $slot->id) }}" onsubmit="return confirm('Delete this slot?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-delete">DELETE</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="empty-row">No records found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- Pagination Footer -->
                <div class="pagination-row">
                    <span class="showing-text">
                        Showing {{ $slots->firstItem() }}–{{ $slots->lastItem() }} of {{ $slots->total() }} results
                    </span>
                    <div class="pagination">
                        @if($slots->onFirstPage())
                            <span class="page-btn disabled">&lt; Previous Page</span>
                        @else
                            <a href="{{ $slots->previousPageUrl() }}" class="page-btn">&lt; Previous Page</a>
                        @endif

                        @foreach($slots->getUrlRange(1, $slots->lastPage()) as $page => $url)
                            @if($page == $slots->currentPage())
                                <span class="page-num active">{{ $page }}</span>
                            @elseif($page == 1 || $page == $slots->lastPage() || abs($page - $slots->currentPage()) <= 1)
                                <a href="{{ $url }}" class="page-num">{{ $page }}</a>
                            @elseif(abs($page - $slots->currentPage()) == 2)
                                <span class="page-ellipsis">...</span>
                            @endif
                        @endforeach

                        @if($slots->hasMorePages())
                            <a href="{{ $slots->nextPageUrl() }}" class="page-btn">Next Page &gt;</a>
                        @else
                            <span class="page-btn disabled">Next Page &gt;</span>
                        @endif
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

        function printQR() {
            const qrImg = document.getElementById('previewQrImg');
            const slotLabel = document.getElementById('previewSlotLabel')?.textContent || '';
            const urlLabel = document.getElementById('previewUrlLabel')?.textContent || '';
            if (!qrImg || !qrImg.src) return;
            const win = window.open('', '_blank');
            win.document.write(`
                <html><head><title>Print QR</title>
                <style>
                    body { text-align:center; padding:40px; font-family:Arial,sans-serif; }
                    img { width:200px; height:200px; }
                    .qr-label { font-size:16px; font-weight:bold; margin-top:10px; }
                    .qr-url { font-size:12px; color:#666; margin-top:5px; }
                </style>
                </head>
                <body>
                    <img src="${qrImg.src}">
                    <p class="qr-label">${slotLabel}</p>
                    <p class="qr-url">${urlLabel}</p>
                </body></html>
            `);
            win.document.close();
            win.print();
        }

        let selectedSlotId = null;

        document.querySelectorAll('.slot-row').forEach(row => {
            row.addEventListener('click', function(e) {
                if (e.target.closest('form') || e.target.closest('.btn-delete')) return;

                document.querySelectorAll('.slot-row').forEach(r => r.classList.remove('selected-row'));

                this.classList.add('selected-row');

                const slotId = this.dataset.slotId;
                const slotCode = this.dataset.slotCode;
                const status = this.dataset.status;

                selectedSlotId = slotId;
                document.getElementById('selectedSlotId').value = slotId;

                document.getElementById('selectedSlotCode').textContent = slotCode;
                document.getElementById('selectedSlotInfo').style.display = 'block';

                const placeholder = document.getElementById('qrPlaceholder');
                const img = document.getElementById('previewQrImg');
                const label = document.getElementById('previewSlotLabel');
                const urlLabel = document.getElementById('previewUrlLabel');

                if (placeholder) placeholder.style.display = 'none';
                img.style.display = 'block';
                label.style.display = 'block';
                label.textContent = slotCode;

                const publicUrl = '/guest-qr/' + encodeURIComponent(slotCode);
                img.src = publicUrl;
                urlLabel.textContent = publicUrl;
                urlLabel.style.display = 'block';
            });
        });

        document.getElementById('assignForm').addEventListener('submit', function(e) {
            const name = document.getElementById('guestName').value.trim();
            if (!selectedSlotId) {
                e.preventDefault();
                alert('Please select a slot from the table first.');
                return;
            }
            if (!name) {
                e.preventDefault();
                alert('Please fill out the guest name first.');
                return;
            }
        });
    </script>

</body>
</html>
