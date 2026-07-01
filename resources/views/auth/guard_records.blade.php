<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>LAGDA - Manage Records</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/guard_responsive.css'])
</head>
<body>

    {{-- ===== DESKTOP HEADER ===== --}}
    <header class="desktop-header">
        <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo"></div>
        <div class="header-text">
            <h1>Batangas State University</h1>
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
                    <li class="active"><a href="{{ route('guard.records') }}"><i class="fa-solid fa-folder"></i><span>Manage Records</span></a></li>
                    <li><a href="{{ route('guard.scan_qr') }}"><i class="fa-solid fa-qrcode"></i><span>Scan QR Code</span></a></li>
                    <li><a href="{{ route('guard.frames') }}"><i class="fa-solid fa-camera"></i><span>Captured Frames</span></a></li>
                </ul>
            </div>

        </aside>

        <main class="main-content">
            <div class="records-panel">
                <h2 class="page-title">Logged Entry Records</h2>

                @if(session('success'))
                    <div class="alert-success">{{ session('success') }}</div>
                @endif

                <form method="GET" action="{{ route('guard.records') }}" class="filters-row">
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
                                <input type="date" name="date" value="{{ request('date') }}">
                            </div>
                        </div>
                        <div class="type-toggle">
                            <a href="{{ route('guard.records', ['user_type' => 'student', 'search' => request('search'), 'date' => request('date')]) }}"
                               class="toggle-btn {{ request('user_type', 'student') === 'student' ? 'active' : '' }}">Student</a>
                            <a href="{{ route('guard.records', ['user_type' => 'guest', 'search' => request('search'), 'date' => request('date')]) }}"
                               class="toggle-btn {{ request('user_type') === 'guest' ? 'active' : '' }}">Guest</a>
                        </div>
                    </div>
                </form>

                <div class="table-section">
                    <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                @if($userType === 'guest')
                                    <th>Full Name</th><th>QR Code</th><th>Entry Date</th><th>Time</th>
                                @else
                                    <th>SR Code</th><th>Full Name</th><th>Dept.</th><th>Vehicle Type</th><th>Entry Date</th><th>Entry Time</th><th>Entry Status</th><th>Sticker No.</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($records as $record)
                            <tr>
                                @if($userType === 'guest')
                                    <td>{{ $record->full_name }}</td>
                                    <td class="qr-cell">{{ $record->qr_code }}</td>
                                    <td>{{ $record->entry_date->format('F d, Y') }}</td>
                                    <td>{{ $record->entry_time }}</td>
                                @else
                                    <td>{{ $record->sr_code }}</td>
                                    <td>{{ $record->full_name }}</td>
                                    <td>{{ $record->dept }}</td>
                                    <td>{{ $record->vehicle_type }}</td>
                                    <td>{{ $record->entry_date->format('F d, Y') }}</td>
                                    <td>{{ $record->entry_time }}</td>
                                    <td><span class="{{ $record->entry_status === 'Normal Entry' ? 'status-normal' : 'status-warn' }}">{{ $record->entry_status }}</span></td>
                                    <td>{{ $record->sticker_no }}</td>
                                @endif
                            </tr>
                             @empty
                             <tr><td colspan="{{ $userType === 'guest' ? 4 : 8 }}" class="empty-cell">No records found.</td></tr>
                             @endforelse
                         </tbody>
                     </table>
                    </div>

                     <div class="pagination-row">
                         <span class="showing-text">Showing {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} of {{ $records->total() }} results</span>
                         <div class="pagination">
                             @if($records->onFirstPage())
                                 <span class="page-btn disabled">&lt; Previous</span>
                             @else
                                 <a href="{{ $records->previousPageUrl() }}" class="page-btn">&lt; Previous</a>
                             @endif
                             @foreach($records->getUrlRange(1, $records->lastPage()) as $page => $url)
                                 @if($page == $records->currentPage())
                                     <span class="page-num active">{{ $page }}</span>
                                 @elseif($page == 1 || $page == $records->lastPage() || abs($page - $records->currentPage()) <= 1)
                                     <a href="{{ $url }}" class="page-num">{{ $page }}</a>
                                @elseif(abs($page - $records->currentPage()) == 2)
                                    <span class="page-ellipsis">...</span>
                                @endif
                            @endforeach
                            @if($records->hasMorePages())
                                <a href="{{ $records->nextPageUrl() }}" class="page-btn">Next &gt;</a>
                            @else
                                <span class="page-btn disabled">Next &gt;</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    {{-- ===== MOBILE HEADER ===== --}}
    <header class="guard-header">
        <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU"></div>
        <div class="header-text">
            <h1>Batangas State University</h1>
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

            <div class="mob-records-header">
                <h2 class="page-subtitle">Entry Records</h2>
                <div class="type-toggle">
                    <form method="GET" action="{{ route('guard.records') }}" id="mobTypeForm" class="inline-form">
                        <input type="hidden" name="search" value="{{ request('search') }}">
                        <input type="hidden" name="date" value="{{ request('date') }}">
                        <button type="submit" name="user_type" value="student" class="{{ request('user_type', 'student') === 'student' ? 'active' : '' }}">Student</button>
                        <button type="submit" name="user_type" value="guest" class="{{ request('user_type') === 'guest' ? 'active' : '' }}">Guest</button>
                    </form>
                </div>
            </div>

            <form method="GET" action="{{ route('guard.records') }}" class="filter-bar">
                <div class="search-wrap">
                    <input type="text" name="search" placeholder="Search" value="{{ request('search') }}">
                    <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
                <div class="date-picker-wrap">
                    <input type="date" name="date" value="{{ request('date') }}" onchange="this.form.submit()" class="hidden-date-input" id="mobDatePicker">
                    <label for="mobDatePicker" class="date-btn"><i class="fa-solid fa-calendar-days"></i><span>{{ request('date') ?: 'Select Date' }}</span><i class="fa-solid fa-chevron-down icon-sm"></i></label>
                </div>
            </form>

            @if(session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif

            <div class="data-card table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            @if($userType === 'guest')
                                <th>Full Name</th><th>QR Code</th><th>Entry Date</th><th>Time</th>
                            @else
                                <th>SR Code</th><th>Full Name</th><th>Dept.</th><th>Vehicle Type</th><th>Entry Date</th><th>Entry Time</th><th>Entry Status</th><th>Sticker No.</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $record)
                        <tr>
                            @if($userType === 'guest')
                                <td>{{ $record->full_name }}</td>
                                <td class="mob-qr-cell">{{ $record->qr_code }}</td>
                                <td>{{ $record->entry_date->format('F d, Y') }}</td>
                                <td>{{ $record->entry_time }}</td>
                            @else
                                <td>{{ $record->sr_code }}</td>
                                <td>{{ $record->full_name }}</td>
                                <td>{{ $record->dept }}</td>
                                <td>{{ $record->vehicle_type }}</td>
                                <td>{{ $record->entry_date->format('M d, Y') }}</td>
                                <td>{{ $record->entry_time }}</td>
                                <td><span class="{{ $record->entry_status === 'Normal Entry' ? 'status-normal' : 'status-warn' }}">{{ $record->entry_status }}</span></td>
                                <td>{{ $record->sticker_no }}</td>
                            @endif
                        </tr>
                        @empty
                        <tr><td colspan="{{ $userType === 'guest' ? 4 : 8 }}" class="empty-state">No records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="table-footer">
                    <span class="showing">Showing {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} of {{ $records->total() }} results</span>
                    <div class="pagination">
                        @if($records->onFirstPage()) <span class="disabled">Prev</span>
                        @else <a href="{{ $records->previousPageUrl() }}">Prev</a> @endif
                        @foreach($records->getUrlRange(1, $records->lastPage()) as $page => $url)
                            @if($page == $records->currentPage()) <span class="active">{{ $page }}</span>
                            @elseif($page == 1 || $page == $records->lastPage() || abs($page - $records->currentPage()) <= 1) <a href="{{ $url }}">{{ $page }}</a>
                            @elseif(abs($page - $records->currentPage()) == 2) <span class="ellipsis">...</span> @endif
                        @endforeach
                        @if($records->hasMorePages()) <a href="{{ $records->nextPageUrl() }}">Next</a>
                        @else <span class="disabled">Next</span> @endif
                    </div>
                </div>
            </div>
        </div>
    </main>

    {{-- ===== BOTTOM NAV ===== --}}
    <nav class="guard-nav">
        <a href="{{ route('guard.records') }}" class="active"><i class="fa-solid fa-folder"></i><span>Manage Records</span></a>
        <a href="{{ route('guard.scan_qr') }}"><i class="fa-solid fa-qrcode"></i><span>Scan QR Code</span></a>
        <a href="{{ route('guard.frames') }}"><i class="fa-solid fa-eye"></i><span>Captured Frames</span></a>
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
    </script>

</body>
</html>
