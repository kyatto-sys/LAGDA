{{--
    ADMIN PAGE: List of PENDING applications (registration/renewal/additional vehicle) — where the admin's verification starts. Has search and type filter, plus a duplicate plate warning.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Verify Document</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css', 'resources/js/live_search.js'])
    @vite(['resources/css/header_sidebar.css'])
</head>
<body>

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

            <h2 class="page-title">Pending Registration & Renewal Request</h2>

            @if(session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif

            {{-- Approve and Reject are pressed from THIS table too, and their
                 refusal comes back here — as the panel's own dialog, so the
                 admin is TOLD instead of facing a page that looks untouched.
                 Outside the live-refresh region, so it survives. --}}
            @include('partials.approve_refusal')

            <!-- Filters -->
            <form method="GET" action="{{ route('admin.verify_document') }}" class="filters-row list-toolbar">
                <div class="filters-left">
                        <div class="search-wrapper">
                            <input type="text" name="search" placeholder="Search" value="{{ request('search') }}" class="live-search-input">
                        </div>
                        <button type="submit" class="btn-search btn-search--icon" title="Search" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
                    </div>

                    <div class="filters-right">
                        <div class="filter-group">
                            <label id="typeFilterLabel">Request Type:</label>
                            @php
                                $reqType = request('type', 'all');
                                $reqLabels = [
                                    'all'                => 'All',
                                    'registration'       => 'Registration',
                                    'renewal'            => 'Renewal',
                                    'additional_vehicle' => 'Additional Vehicle',
                                ];
                            @endphp
                            {{-- Custom menu instead of a native <select>: the browser's
                                 own dropdown list can't be styled, this one matches the
                                 maroon theme. Picking an option re-submits the filter. --}}
                            <div class="custom-select" id="typeSelect">
                                <input type="hidden" name="type" value="{{ $reqType }}">
                                <button type="button" class="custom-select-btn" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="typeFilterLabel">
                                    <span class="custom-select-label">{{ $reqLabels[$reqType] ?? 'All' }}</span>
                                    <i class="fa-solid fa-chevron-down arrow"></i>
                                </button>
                                <div class="custom-select-menu" role="listbox" aria-labelledby="typeFilterLabel">
                                    @foreach ($reqLabels as $value => $text)
                                        <button type="button" class="custom-select-opt{{ $reqType === $value ? ' is-active' : '' }}"
                                                data-value="{{ $value }}" role="option"
                                                aria-selected="{{ $reqType === $value ? 'true' : 'false' }}">
                                            <span>{{ $text }}</span>
                                            <i class="fa-solid fa-check"></i>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
            </form>

            <!-- Table -->
            <div class="table-section" id="verify-table" data-refresh>
                <div class="table-scroll table-scroll--verify">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="row-num">#</th>
                            <th>SR Code</th>
                            <th>Full Name</th>
                            <th>Plate #</th>
                            <th>Type</th>
                            <th>Submission Date</th>
                            <th>View Requirements</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests ?? [] as $req)
                        @php
                            $sr = $req->user->sr_code ?? ($req->form_data['sr_code'] ?? '—');
                            $nm = $req->user->name ?? (trim(($req->form_data['first_name'] ?? '') . ' ' . ($req->form_data['middle_name'] ?? '') . ' ' . ($req->form_data['last_name'] ?? '')) ?: '—');
                            $plate = $req->form_data['plate_number'] ?? '—';
                            // A renewal's plate is its own vehicle's, carried
                            // over — the row it matches IS the vehicle being
                            // renewed, so the badge would fire on every
                            // renewal. The rule speaks only for fresh filings
                            // (the details-page alert and the approve check
                            // are worded the same way).
                            $isDuplicate = $req->type !== 'renewal' && $plate !== '—' && $existingPlates->has($plate);
                        @endphp
                        <tr class="clickable-row {{ $isDuplicate ? 'row-duplicate-plate' : '' }}" data-href="{{ route('admin.verify_detail', $req->id) }}">
                            <td class="row-num">{{ $loop->iteration }}</td>
                            <td>{{ $sr }}</td>
                            <td>
                                {{ $nm }}
                                @if($deadMailboxes->has($req->id))
                                    <span class="mailbox-warning" title="The G-Suite email {{ $deadMailboxes[$req->id] }} cannot receive mail — the mailbox does not exist. Approving this would be refused (no account is created).">
                                        ⚠ Email does not exist
                                    </span>
                                @endif
                            </td>
                            <td>
                                {{ $plate }}
                                @if($isDuplicate)
                                    <span class="duplicate-badge" title="Plate number {{ $plate }} is already registered to {{ $existingPlates[$plate] ?? 'another student' }} — approving this is refused.">
                                        <i class="fa-solid fa-triangle-exclamation"></i>
                                    </span>
                                @endif
                            </td>
                            <td>{{ $req->type === 'additional_vehicle' ? 'Additional Vehicle' : ucfirst($req->type) }}</td>
                            <td>{{ \Carbon\Carbon::parse($req->created_at)->format('m/d/y') }}</td>
                            <td class="text-center">
                                @php
                                    $docs = collect($req->documents ?? [])->map(function ($d) {
                                        $ext = pathinfo($d['path'], PATHINFO_EXTENSION);
                                        return [
                                            'label' => $d['label'],
                                            'path'  => route('document.serve', ['path' => $d['path']]),
                                            'type'  => strtolower($ext ?: ($d['type'] ?? 'file')) === 'bin' ? 'pdf' : ($ext ?: ($d['type'] ?? 'file')),
                                        ];
                                    })->values()->toArray();
                                @endphp
                                <button
                                    class="btn-view-files"
                                    data-name="{{ addslashes($nm) }}"
                                    data-sr="{{ addslashes($sr) }}"
                                    data-doc-json="{{ json_encode($docs) }}"
                                    onclick="openModalFromData(this)">
                                    View Files
                                </button>
                            </td>
                            <td>
                                <div class="actions">
                                    <form method="POST" action="{{ route('admin.approve', $req->id) }}">
                                        @csrf
                                        <button type="submit" class="btn-approve">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.reject', $req->id) }}">
                                        @csrf
                                        <button type="submit" class="btn-reject">Reject</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="empty-cell">No pending requests.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
        </div>
        </div>

    </div>
</div>

    <!-- Modal -->
    <div id="modal-overlay" class="modal-overlay" onclick="handleOverlayClick(event)">
        <div class="modal-box">
            <div class="modal-header">
                <div>
                    <div class="modal-name" id="modal-name">—</div>
                    <div class="modal-sr" id="modal-sr">—</div>
                </div>
                <button onclick="closeModal()" class="modal-close">&#10005;</button>
            </div>
            <div class="modal-section-label">Submitted Documents</div>
            <div class="modal-docs" id="modal-docs"></div>
            <button onclick="closeModal()" class="modal-close-btn">Close</button>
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

        // Request Type dropdown: open/close the custom menu, close it on
        // outside click / Escape, and re-submit the filter when the value
        // actually changes (picking the current value only closes the menu).
        (function () {
            var wrap = document.getElementById('typeSelect');
            if (!wrap) return;
            var btn = wrap.querySelector('.custom-select-btn');
            var hidden = wrap.querySelector('input[name="type"]');
            var label = wrap.querySelector('.custom-select-label');
            var opts = wrap.querySelectorAll('.custom-select-opt');

            function setOpen(open) {
                wrap.classList.toggle('is-open', open);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            }

            btn.addEventListener('click', function () {
                setOpen(!wrap.classList.contains('is-open'));
            });
            document.addEventListener('click', function (e) {
                if (!wrap.contains(e.target)) setOpen(false);
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') setOpen(false);
            });

            opts.forEach(function (opt) {
                opt.addEventListener('click', function () {
                    setOpen(false);
                    if (opt.getAttribute('data-value') === hidden.value) return;
                    hidden.value = opt.getAttribute('data-value');
                    label.textContent = opt.querySelector('span').textContent;
                    var form = wrap.closest('form');
                    if (form) form.submit();
                });
            });
        })();


        const fileIcons = {
            pdf: '',
            jpg: '',
            jpeg: '',
            png: '',
        };

        function openModalFromData(btn) {
            const name = btn.getAttribute('data-name');
            const sr = btn.getAttribute('data-sr');
            document.getElementById('modal-name').textContent = name;
            document.getElementById('modal-sr').textContent = sr;

            const container = document.getElementById('modal-docs');
            container.innerHTML = '';

            // Build doc list from the button\'s data-doc-json attribute
            const docJson = btn.getAttribute('data-doc-json');
            if (docJson) {
                const docs = JSON.parse(docJson);
                const fileIcons = {
                    pdf: '',
                    jpg: '',
                    jpeg: '',
                    png: '',
                };
                docs.forEach(doc => {
                    const icon = fileIcons[doc.type?.toLowerCase()] ?? '📎';
                    const link = document.createElement('a');
                    link.href = doc.path;
                    link.target = '_blank';
                    link.className = 'modal-doc-item';
                    link.innerHTML = `
                        <span class="doc-icon">${icon}</span>
                        <span class="doc-label">${doc.label}</span>
                        <span class="doc-type">${doc.type?.toUpperCase() ?? 'FILE'}</span>
                    `;
                    container.appendChild(link);
                });
            }

            document.getElementById('modal-overlay').classList.add('active');
        }

        function closeModal() {
            document.getElementById('modal-overlay').classList.remove('active');
        }

        function handleOverlayClick(e) {
            if (e.target === document.getElementById('modal-overlay')) closeModal();
        }

        // Clickable table rows — navigate to detail page.
        // DELEGATED on the document: live refresh replaces the table body
        // every few seconds, and a listener bound to a row that has since
        // been swapped away would leave every NEW row unclickable.
        document.addEventListener('click', function(e) {
            const row = e.target.closest('.clickable-row');
            if (!row) return;
            if (e.target.closest('button, a, input, form')) return;
            const href = row.dataset.href;
            if (href) window.location.href = href;
        });
    </script>

    @include('partials.live_refresh')

</body>
</html>