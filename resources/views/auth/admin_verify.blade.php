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
    @vite(['resources/css/admin_main.css'])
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

        <!-- Sidebar -->
@include('partials.admin_sidebar')

        <!-- Main Content -->
        <div class="main-content">
            <div class="records-panel">

            <h2 class="page-title">Pending Registration & Renewal Request</h2>

            @if(session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif

            <!-- Filters -->
            <form method="GET" action="{{ route('admin.verify_document') }}" class="filters-row">
                <div class="filters-left">
                        <div class="search-wrapper">
                            <input type="text" name="search" placeholder="Search" value="{{ request('search') }}" class="live-search-input">
                        </div>
                        <button type="submit" class="btn-search">Search</button>
                    </div>

                    <div class="filters-right">
                        <div class="filter-group">
                            <label>Request Type:</label>
                            <div class="select-wrapper">
                                <select name="type" onchange="this.form.submit()">
                                    <option value="all" {{ request('type', 'all') === 'all' ? 'selected' : '' }}>All</option>
                                    <option value="registration" {{ request('type') === 'registration' ? 'selected' : '' }}>Registration</option>
                                    <option value="renewal" {{ request('type') === 'renewal' ? 'selected' : '' }}>Renewal</option>
                                    <option value="additional_vehicle" {{ request('type') === 'additional_vehicle' ? 'selected' : '' }}>Additional Vehicle</option>
                                </select>
                                <i class="fa-solid fa-chevron-down arrow"></i>
                            </div>
                        </div>
                    </div>
            </form>

            <!-- Table -->
            <div class="table-section">
                <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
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
                            $isDuplicate = $plate !== '—' && $existingPlates->has($plate);
                        @endphp
                        <tr class="clickable-row {{ $isDuplicate ? 'row-duplicate-plate' : '' }}" data-href="{{ route('admin.verify_detail', $req->id) }}">
                            <td>{{ $sr }}</td>
                            <td>{{ $nm }}</td>
                            <td>
                                {{ $plate }}
                                @if($isDuplicate)
                                    <span class="duplicate-badge" title="Plate number already registered">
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
                                            'path'  => \Illuminate\Support\Facades\Storage::url($d['path']),
                                            'type'  => $ext ?: ($d['type'] ?? 'file'),
                                        ];
                                    })->values()->toArray();
                                @endphp
                                <button
                                    class="btn-view-files"
                                    onclick="openModal(
                                        '{{ $sr }}',
                                        '{{ $nm }}',
                                        {{ json_encode($docs) }}
                                    )">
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
                            <td colspan="7" class="empty-cell">No pending requests.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>

                <!-- Pagination -->
                @if(method_exists($requests, 'firstItem'))
                <div class="pagination-row">
                    <span class="showing-text">
                        Showing {{ $requests->firstItem() }}–{{ $requests->lastItem() }} of {{ $requests->total() }} results
                    </span>
                    <div class="pagination">
                        @if($requests->onFirstPage())
                            <span class="page-btn disabled"><i class="fa-solid fa-chevron-left"></i></span>
                        @else
                            <a href="{{ $requests->previousPageUrl() }}" class="page-btn"><i class="fa-solid fa-chevron-left"></i></a>
                        @endif

                        <span class="page-num active">{{ $requests->currentPage() }}</span>

                        @if($requests->hasMorePages())
                            <a href="{{ $requests->nextPageUrl() }}" class="page-btn"><i class="fa-solid fa-chevron-right"></i></a>
                        @else
                            <span class="page-btn disabled"><i class="fa-solid fa-chevron-right"></i></span>
                        @endif
                    </div>
                </div>
                @endif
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

    <script>
        function updateDateTime() {
            const now = new Date();
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'numeric', day: 'numeric' };
            document.getElementById('date').textContent = now.toLocaleDateString('en-US', dateOptions);
            document.getElementById('time').textContent = now.toLocaleTimeString('en-US');
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);

        document.querySelectorAll('.live-search-input').forEach(function(input) {
            var timer;
            input.addEventListener('input', function() {
                clearTimeout(timer);
                var form = input.closest('form');
                timer = setTimeout(function() { form.submit(); }, 500);
            });
        });

        const fileIcons = {
            pdf: '',
            jpg: '',
            jpeg: '',
            png: '',
        };

        function openModal(name, sr, documents) {
            document.getElementById('modal-name').textContent = name;
            document.getElementById('modal-sr').textContent = sr;

            const container = document.getElementById('modal-docs');
            container.innerHTML = '';

            documents.forEach(doc => {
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

            document.getElementById('modal-overlay').classList.add('active');
        }

        function closeModal() {
            document.getElementById('modal-overlay').classList.remove('active');
        }

        function handleOverlayClick(e) {
            if (e.target === document.getElementById('modal-overlay')) closeModal();
        }

        // Clickable table rows — navigate to detail page
        document.querySelectorAll('.clickable-row').forEach(row => {
            row.addEventListener('click', function(e) {
                if (e.target.closest('button, a, input, form')) return;
                const href = this.dataset.href;
                if (href) window.location.href = href;
            });
        });
    </script>

</body>
</html>