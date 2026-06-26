<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Captured Frames</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css'])
    <style>
        .filters-row { margin-bottom: 20px; }
    </style>
</head>
<body>

    <div class="header">
        <div class="logo">
            <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
        </div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <p>Logging Automation for Gate-entry Acquisition System | Admin Panel</p>
        </div>
        <div class="header-right">
            <div class="datetime">
                <span id="date"></span><br>
                <span id="time"></span>
            </div>
            <div class="user-info">
                <div class="user-avatar"><i class="fa-solid fa-circle-user"></i></div>
                <div>Hello<br><strong>Admin!</strong></div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>

    <div class="layout">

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
                    <li><a href="{{ route('admin.temp_qrcode') }}"><i class="fa-solid fa-qrcode"></i><span>Temporary QR Code</span></a></li>
                    <li class="active"><a href="{{ route('admin.captured_frames') }}"><i class="fa-solid fa-camera"></i><span>Captured Frames</span></a></li>
                </ul>
            </div>
            <div class="sidebar-bottom">
                <div class="sidebar-divider"></div>
                <ul>
                    <li><a href="{{ route('admin.update_password') }}"><i class="fa-solid fa-key"></i><span>Update Password</span></a></li>
                </ul>
            </div>
        </div>

        <div class="main-content">
            <div class="records-panel">

                <h2 class="page-title">Captured Frames</h2>

                <form method="GET" action="{{ route('admin.captured_frames') }}" class="filters-row" style="margin-bottom:20px;">
                    <div class="filters-left">
                        <div class="search-wrapper">
                            <input type="text" name="search" placeholder="Search" value="{{ request('search') }}">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </div>
                        <button type="submit" class="btn-search">Search</button>
                    </div>
                    <div class="filters-right">
                        <div class="filter-group">
                            <label>Filter by Date:</label>
                            <div class="select-wrapper">
                                <i class="fa-solid fa-calendar-days"></i>
                                <input type="date" name="date" value="{{ request('date') }}" onchange="this.form.submit()">
                            </div>
                        </div>
                    </div>
                </form>

                <div class="table-section">
                    <div class="frame-gallery">
                        @forelse($frames ?? [] as $frame)
                        <div class="frame-card" onclick="openImgModal({{ $frame->id }}, '{{ $frame->captured_date?->format('F d, Y') ?? '—' }}')">
                            <div class="frame-placeholder">
                                <i class="fa-solid fa-camera"></i>
                                <span class="cam-label">{{ $frame->camera_name ?? 'Gate Camera' }}</span>
                            </div>
                            <div class="frame-meta">
                                <span class="fid">Frame #{{ $frame->id }}</span>
                                <span class="fdatetime">{{ $frame->captured_date?->format('F d, Y') ?? '—' }} &middot; {{ $frame->captured_time ?? '—' }}</span>
                            </div>
                        </div>
                        @empty
                        <div style="grid-column:1/-1;padding:40px;color:#888;text-align:center;">No frames found.</div>
                        @endforelse
                    </div>

                    <div class="pagination-row">
                        <span class="showing-text">Showing {{ $frames->firstItem() ?? 0 }}–{{ $frames->lastItem() ?? 0 }} of {{ $frames->total() ?? 0 }} results</span>
                        <div class="pagination">
                            @if ($frames->onFirstPage())
                                <span class="page-btn disabled">&lt; Previous Page</span>
                            @else
                                <a href="{{ $frames->previousPageUrl() }}" class="page-btn">&lt; Previous Page</a>
                            @endif

                            @foreach ($frames->getUrlRange(1, $frames->lastPage()) as $page => $url)
                                @if ($page == $frames->currentPage())
                                    <span class="page-num active">{{ $page }}</span>
                                @else
                                    <a href="{{ $url }}" class="page-num">{{ $page }}</a>
                                @endif
                            @endforeach

                            @if ($frames->hasMorePages())
                                <a href="{{ $frames->nextPageUrl() }}" class="page-btn">Next Page &gt;</a>
                            @else
                                <span class="page-btn disabled">Next Page &gt;</span>
                            @endif
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div class="modal-overlay" id="imgModal">
        <div class="img-modal-box">
            <h3 id="imgModalTitle">Captured Frame</h3>
            <div class="img-modal-placeholder">
                <i class="fa-solid fa-camera"></i>
            </div>
            <button class="btn-close-img" onclick="closeImgModal()">Close</button>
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

        function openImgModal(id, date) {
            document.getElementById('imgModalTitle').textContent = `Captured Frame — ID ${id} | ${date}`;
            document.getElementById('imgModal').classList.add('active');
        }
        function closeImgModal() { document.getElementById('imgModal').classList.remove('active'); }

        document.getElementById('imgModal').addEventListener('click', function(e) {
            if (e.target === this) this.classList.remove('active');
        });
    </script>

</body>
</html>
