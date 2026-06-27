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
        <div class="logo">
            <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
        </div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <p>Logging Automation for Gate-entry Data Acquisition System | Admin Panel</p>
        </div>
        <div class="header-right">
            <div class="datetime">
                <span id="date"></span><br>
                <span id="time"></span>
            </div>
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fa-solid fa-circle-user"></i>
                </div>
                <div>Hello<br><strong>Admin!</strong></div>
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
                    <li class="active"><a href="{{ route('admin.verify_document') }}"><i class="fa-solid fa-file-circle-check"></i><span>Verify Document</span></a></li>
                </ul>
                <div class="sidebar-divider"></div>
                <div class="sidebar-group-label">Accounts</div>
                <ul>
                    <li><a href="{{ route('admin.manage_accounts') }}"><i class="fa-solid fa-users"></i><span>Manage Account</span></a></li>
                </ul>
                <div class="sidebar-divider"></div>
                <div class="sidebar-group-label">System</div>
                <ul>
                    <li><a href="{{ route('admin.temp_qrcode') }}"><i class="fa-solid fa-qrcode"></i><span>Temporary QR Code</span></a></li>
                    <li><a href="{{ route('admin.captured_frames') }}"><i class="fa-solid fa-camera"></i><span>Captured Frames</span></a></li>
                </ul>
            </div>
            <div class="sidebar-bottom">
                <div class="sidebar-divider"></div>
                <ul>
                    <li><a href="{{ route('admin.update_password') }}"><i class="fa-solid fa-key"></i><span>Update Password</span></a></li>
                </ul>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="records-panel">

            <h2 class="page-title">Pending Registration & Renewal Request</h2>

            @if(session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif

            <!-- Filters -->
            <form method="GET" action="{{ route('admin.verify_document') }}" class="filters">
                <div class="filters-row">
                    <div class="filters-left">
                        <div class="search-wrapper">
                            <input type="text" name="search" placeholder="Search" value="{{ request('search') }}">
                            <i class="fa-solid fa-magnifying-glass"></i>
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
                                </select>
                                <i class="fa-solid fa-chevron-down arrow"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Table -->
            <div class="table-section">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>SR Code</th>
                            <th>Full Name</th>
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
                        @endphp
                        <tr class="clickable-row" data-href="{{ route('admin.verify_detail', $req->id) }}">
                            <td>{{ $sr }}</td>
                            <td>{{ $nm }}</td>
                            <td>{{ ucfirst($req->type) }}</td>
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
                        {{-- Placeholder rows --}}
                        <tr>
                            <td>23-67567</td>
                            <td>Maria Santos</td>
                            <td>Registration</td>
                            <td>04/01/26</td>
                            <td class="text-center">
                                <button class="btn-view-files" onclick="openModal('Maria Santos', '23-67567', [
                                    {label: 'OR/CR', path: '#', type: 'pdf'},
                                    {label: 'Auth. Letter', path: '#', type: 'pdf'},
                                    {label: 'Guardian Valid ID', path: '#', type: 'jpg'},
                                    {label: 'Driver\'s License', path: '#', type: 'jpg'}
                                ])">View Files</button>
                            </td>
                            <td>
                                <div class="actions">
                                    <button class="btn-approve">Approve</button>
                                    <button class="btn-reject">Reject</button>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>24-54321</td>
                            <td>Yvaine Limo</td>
                            <td>Renewal</td>
                            <td>04/01/26</td>
                            <td class="text-center-cell">
                                <button class="btn-view-files" onclick="openModal('Yvaine Limo', '24-54321', [
                                    {label: 'OR/CR', path: '#', type: 'pdf'},
                                    {label: 'Auth. Letter', path: '#', type: 'pdf'},
                                    {label: 'Guardian Valid ID', path: '#', type: 'jpg'},
                                    {label: 'Driver\'s License', path: '#', type: 'jpg'}
                                ])">View Files</button>
                            </td>
                            <td>
                                <div class="actions">
                                    <button class="btn-approve">Approve</button>
                                    <button class="btn-reject">Reject</button>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>23-99345</td>
                            <td>Yvon Cruz</td>
                            <td>Renewal</td>
                            <td>04/01/26</td>
                            <td class="text-center-cell">
                                <button class="btn-view-files" onclick="openModal('Yvon Cruz', '23-99345', [
                                    {label: 'OR/CR', path: '#', type: 'pdf'},
                                    {label: 'Guardian Valid ID', path: '#', type: 'jpg'},
                                    {label: 'Driver\'s License', path: '#', type: 'jpg'}
                                ])">View Files</button>
                            </td>
                            <td>
                                <div class="actions">
                                    <button class="btn-approve">Approve</button>
                                    <button class="btn-reject">Reject</button>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>24-69067</td>
                            <td>Steve Harvey</td>
                            <td>Registration</td>
                            <td>04/01/26</td>
                            <td class="text-center-cell">
                                <button class="btn-view-files" onclick="openModal('Steve Harvey', '24-69067', [
                                    {label: 'OR/CR', path: '#', type: 'pdf'},
                                    {label: 'Guardian Valid ID', path: '#', type: 'jpg'},
                                    {label: 'Driver\'s License', path: '#', type: 'jpg'}
                                ])">View Files</button>
                            </td>
                            <td>
                                <div class="actions">
                                    <button class="btn-approve">Approve</button>
                                    <button class="btn-reject">Reject</button>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- Pagination -->
                <div class="pagination-row">
                    <span class="showing-text">Showing 1–4 of 60 results</span>
                    <div class="pagination">
                        <span class="page-btn disabled">&lt; Previous Page</span>
                        <span class="page-num active">1</span>
                        <a href="#" class="page-num">2</a>
                        <a href="#" class="page-num">3</a>
                        <span class="page-ellipsis">...</span>
                        <a href="#" class="page-num">15</a>
                        <a href="#" class="page-btn">Next Page &gt;</a>
                </div>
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

    <script>
        function updateDateTime() {
            const now = new Date();
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'numeric', day: 'numeric' };
            document.getElementById('date').textContent = now.toLocaleDateString('en-US', dateOptions);
            document.getElementById('time').textContent = now.toLocaleTimeString('en-US');
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);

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