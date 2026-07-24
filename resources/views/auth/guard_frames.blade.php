<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>LAGDA - Captured Frames</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/guard_responsive.css'])
</head>
<body>

    {{-- ===== DESKTOP HEADER ===== --}}
    <header class="desktop-header">
        <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo"></div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <div class="univ-tag">The National Engineering University</div>
            <p>Logging Automation for Gate-entry Data Acquisition System | Guard Panel</p>
        </div>
        <div class="header-right">
            <div class="datetime">
                <span id="deskDate"></span><br><span id="deskTime"></span>
            </div>
            <div class="user-info">
                <div class="user-avatar"><i class="fa-solid fa-circle-user"></i></div>
                <div>Hello<br><strong>Guard!</strong></div>
            </div>
            <form method="POST" action="{{ route('guard.logout') }}" class="form-inline">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </header>

    {{-- ===== DESKTOP LAYOUT ===== --}}
    <div class="desktop-layout">
        <aside class="desktop-sidebar">
            <div class="sidebar-top">
                <div class="sidebar-group-label">Management</div>
                <ul>
                    <li><a href="{{ route('guard.records') }}"><i class="fa-solid fa-folder"></i><span>Manage Records</span></a></li>
                    <li><a href="{{ route('guard.scan_qr') }}"><i class="fa-solid fa-qrcode"></i><span>Scan QR Code</span></a></li>
                    <li class="active"><a href="{{ route('guard.frames') }}"><i class="fa-solid fa-camera"></i><span>Captured Frames</span></a></li>
                </ul>
            </div>

        </aside>

        <main class="main-content">
            <div class="records-panel">
                <h2 class="page-title">Captured Frames</h2>

                <form method="GET" action="{{ route('guard.frames') }}" class="filters-row">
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

                @if(session('success'))
                    <div class="alert-success">{{ session('success') }}</div>
                @endif

                <div class="table-section">
                    <div class="frame-gallery">
                        @forelse($frames ?? [] as $frame)
                        <div class="frame-card" onclick="openDeskModal({{ $frame->id }}, '{{ $frame->captured_date?->format('F d, Y') ?? '—' }}', '{{ asset('storage/' . $frame->image_path) }}')">
                            <div class="frame-placeholder">
                                @if($frame->image_path)
                                <img src="{{ asset('storage/' . $frame->image_path) }}" alt="Frame {{ $frame->id }}" style="position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover;">
                                @endif
                                <i class="fa-solid fa-camera" @if($frame->image_path) style="display:none" @endif></i>
                                <span class="cam-label">{{ $frame->camera_name ?? 'Gate Camera' }}</span>
                            </div>
                            <div class="frame-meta">
                                <span class="fid">Frame #{{ $frame->id }}</span>
                                <span class="fdatetime">{{ $frame->captured_date?->format('F d, Y') ?? '—' }} &middot; {{ $frame->captured_time ?? '—' }}</span>
                            </div>
                        </div>
                        @empty
                        <div class="frame-empty">No frames found.</div>
                        @endforelse
                    </div>

                    <div class="pagination-row">
                        <span class="showing-text">Showing {{ $frames->firstItem() ?? 0 }}–{{ $frames->lastItem() ?? 0 }} of {{ $frames->total() ?? 0 }} results</span>
                        <div class="pagination">
                            @if ($frames->onFirstPage())
                                <span class="page-btn disabled">&lt; Previous</span>
                            @else
                                <a href="{{ $frames->previousPageUrl() }}" class="page-btn">&lt; Previous</a>
                            @endif
                            @foreach ($frames->getUrlRange(1, $frames->lastPage()) as $page => $url)
                                @if ($page == $frames->currentPage())
                                    <span class="page-num active">{{ $page }}</span>
                                @else
                                    <a href="{{ $url }}" class="page-num">{{ $page }}</a>
                                @endif
                            @endforeach
                            @if ($frames->hasMorePages())
                                <a href="{{ $frames->nextPageUrl() }}" class="page-btn">Next &gt;</a>
                            @else
                                <span class="page-btn disabled">Next &gt;</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    {{-- Desktop modal --}}
    <div class="modal-overlay" id="deskFrameModal">
        <div class="img-modal-box">
            <h3 id="deskModalTitle">Captured Frame</h3>
            <div class="img-modal-placeholder">
                <img id="deskModalImg" src="" alt="Captured Frame" style="max-width:100%;max-height:70vh;display:none;">
                <i class="fa-solid fa-camera" id="deskModalIcon"></i>
            </div>
            <button class="btn-close-img" onclick="closeDeskModal()">Close</button>
        </div>
    </div>

    {{-- ===== MOBILE HEADER ===== --}}
    <header class="guard-header">
        <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU"></div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <div class="univ-tag">The National Engineering University</div>
            <p>Logging Automation for Gate-entry Data Acquisition System | Guard Panel</p>
        </div>
        <div class="header-right">
            <div class="greeting">Hello<strong> Guard!</strong><div class="datetime-stamp" id="mobDtStamp"></div></div>
            <form method="POST" action="{{ route('guard.logout') }}" class="form-inline">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </header>

    {{-- ===== MOBILE CONTENT ===== --}}
    <main class="guard-content">
        <div class="records-container">

            <h2 class="page-subtitle">Captured Frames</h2>

            <form method="GET" action="{{ route('guard.frames') }}" class="search-bar">
                <input type="text" name="search" placeholder="Search" value="{{ request('search') }}">
                <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>

            <div class="data-card table-scroll">
                <table class="data-table">
                    <thead>
                        <tr><th>ID</th><th>Date</th><th>Timestamp</th><th>Camera</th><th>Image</th></tr>
                    </thead>
                    <tbody>
                        @forelse($frames ?? [] as $frame)
                        <tr>
                            <td><strong>{{ $frame->id }}</strong></td>
                            <td>{{ $frame->captured_date?->format('F d, Y') ?? '—' }}</td>
                            <td>{{ $frame->captured_time ?? '—' }}</td>
                            <td>{{ $frame->camera_name ?? 'Gate Camera' }}</td>
                            <td><a href="#" onclick="openMobModal({{ $frame->id }}, '{{ $frame->captured_date?->format('F d, Y') ?? '—' }}', '{{ asset('storage/' . $frame->image_path) }}')" class="view-image-link">View Image</a></td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="empty-state">No frames found.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="table-footer">
                    <span class="showing">Showing {{ $frames->firstItem() ?? 0 }}–{{ $frames->lastItem() ?? 0 }} of {{ $frames->total() ?? 0 }} results</span>
                    <div class="pagination">
                        @if($frames->onFirstPage()) <span class="disabled">Prev</span>
                        @else <a href="{{ $frames->previousPageUrl() }}">Prev</a> @endif
                        @foreach($frames->getUrlRange(1, $frames->lastPage()) as $page => $url)
                            @if($page == $frames->currentPage()) <span class="active">{{ $page }}</span>
                            @else <a href="{{ $url }}">{{ $page }}</a> @endif
                        @endforeach
                        @if($frames->hasMorePages()) <a href="{{ $frames->nextPageUrl() }}">Next</a>
                        @else <span class="disabled">Next</span> @endif
                    </div>
                </div>
            </div>
        </div>
    </main>

    {{-- Mobile modal --}}
    <div class="modal-overlay" id="mobFrameModal">
        <div class="modal-box">
            <h3 id="mobModalTitle">Captured Frame</h3>
            <div class="modal-placeholder">
                <img id="mobModalImg" src="" alt="Captured Frame" style="max-width:100%;max-height:70vh;display:none;">
                <i class="fa-solid fa-camera" id="mobModalIcon"></i>
            </div>
            <button class="modal-close" onclick="closeMobModal()">Close</button>
        </div>
    </div>

    {{-- ===== BOTTOM NAV ===== --}}
    <nav class="guard-nav">
        <a href="{{ route('guard.records') }}"><i class="fa-solid fa-folder"></i><span>Manage Records</span></a>
        <a href="{{ route('guard.scan_qr') }}"><i class="fa-solid fa-qrcode"></i><span>Scan QR Code</span></a>
        <a href="{{ route('guard.frames') }}" class="active"><i class="fa-solid fa-eye"></i><span>Captured Frames</span></a>
    </nav>

    <script>
        function updateClock() {
            const now = new Date();
            const opts = { weekday:'long', year:'numeric', month:'numeric', day:'numeric' };
            const d = now.toLocaleDateString('en-US', opts);
            const t = now.toLocaleTimeString('en-US');
            var el = document.getElementById('deskDate'); if (el) el.textContent = d;
            el = document.getElementById('deskTime'); if (el) el.textContent = t;
            el = document.getElementById('mobDtStamp'); if (el) el.textContent = d + ' ' + t;
        }
        updateClock();
        setInterval(updateClock, 1000);

        function openDeskModal(id, date, imgUrl) {
            document.getElementById('deskModalTitle').textContent = 'Captured Frame — ID ' + id + ' | ' + date;
            var img = document.getElementById('deskModalImg');
            var icon = document.getElementById('deskModalIcon');
            if (imgUrl) { img.src = imgUrl; img.style.display = 'block'; icon.style.display = 'none'; }
            else { img.style.display = 'none'; icon.style.display = 'block'; }
            document.getElementById('deskFrameModal').classList.add('active');
        }
        function closeDeskModal() { document.getElementById('deskFrameModal').classList.remove('active'); }
        document.getElementById('deskFrameModal').addEventListener('click', function(e) { if (e.target === this) closeDeskModal(); });

        function openMobModal(id, date, imgUrl) {
            document.getElementById('mobModalTitle').textContent = 'Captured Frame — ID ' + id + ' | ' + date;
            var img = document.getElementById('mobModalImg');
            var icon = document.getElementById('mobModalIcon');
            if (imgUrl) { img.src = imgUrl; img.style.display = 'block'; icon.style.display = 'none'; }
            else { img.style.display = 'none'; icon.style.display = 'block'; }
            document.getElementById('mobFrameModal').classList.add('active');
        }
        function closeMobModal() { document.getElementById('mobFrameModal').classList.remove('active'); }
        document.getElementById('mobFrameModal').addEventListener('click', function(e) { if (e.target === this) closeMobModal(); });
    </script>

</body>
</html>
