{{--
    GUARD PAGE: Today's entry records — the log of everything the guard scanned.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Manage Records</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/header_sidebar.css'])
    @vite(['resources/css/admin_main.css', 'resources/js/auto_refresh.js'])
    @vite(['resources/css/guard_responsive.css'])
</head>
<body>

    {{-- ===== MOBILE HEADER ===== --}}
    <div class="header guard-mobile-header">
        <div class="header-left">
            <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU"></div>
            <div class="header-text">
                <h1>Batangas State University - JPLPC Malvar</h1>
                <div class="univ-tag">The National Engineering University</div>
                <p>Logging Automation for Gate-entry Data Acquisition System | Guard Panel</p>
            </div>
        </div>
        <div class="header-right">
            <form method="POST" action="{{ route('guard.logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>

    {{-- ===== HEADER ===== --}}
    <div class="header">
        <div class="header-left">
            <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo"></div>
            <div class="header-text">
                <h1>Batangas State University - JPLPC Malvar</h1>
                <div class="univ-tag">The National Engineering University</div>
                <p>Logging Automation for Gate-entry Data Acquisition System | Guard Panel</p>
            </div>
        </div>
        <div class="header-right">
            @include('partials.admin_sidebar_toggle')
            <div class="user-info">
                <div class="user-avatar"><i class="fa-solid fa-circle-user"></i></div>
                <div class="user-name">Hello<br><strong>Guard!</strong></div>
            </div>
            <div class="datetime">
                <span id="date"></span><br><span id="time"></span>
            </div>
            <form method="POST" action="{{ route('guard.logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>

    {{-- ===== LAYOUT ===== --}}
    <div class="layout">
        @include('partials.guard_sidebar')

        <main class="main-content">
            <div class="records-panel">
                <h2 class="page-title">Logged Entry Records</h2>

                @if(session('success'))
                    <div class="alert-success">{{ session('success') }}</div>
                @endif

                <form method="GET" action="{{ route('guard.records') }}" class="filters-row">
                    <div class="filters-left">
                        <div class="search-wrapper">
                            <input type="text" name="search" placeholder="Search" value="{{ request('search') }}" class="live-search-input">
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
                        <div class="type-toggle">
                            <button type="submit" name="user_type" value="student"
                                class="toggle-btn {{ request('user_type', 'student') === 'student' ? 'active' : '' }}">
                                Student
                            </button>
                            <button type="submit" name="user_type" value="guest"
                                class="toggle-btn {{ request('user_type') === 'guest' ? 'active' : '' }}">
                                Guest
                            </button>
                        </div>
                    </div>
                </form>

                <div class="table-section" id="guard-records-table" data-refresh>
                    <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                @if($userType === 'guest')
                                    <th>Full Name</th><th>QR Code</th><th>Entry Date</th><th>Time</th>
                                @else
                                    <th>SR Code</th><th>Full Name</th><th>Dept.</th><th>Vehicle Type</th><th>Entry Date</th><th>Entry Time</th><th>Sticker No.</th>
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
                                    <td>{{ \Carbon\Carbon::parse($record->entry_time)->format('h:i:s A') }}</td>
                                @else
                                <td>{{ $record->sr_code }}</td>
                                <td>{{ $record->full_name }}</td>
                                <td>{{ $record->dept }}</td>
                                <td>{{ $record->vehicle_type }}</td>
                                <td>{{ $record->entry_date->format('F d, Y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($record->entry_time)->format('h:i:s A') }}</td>
                                <td>{{ $record->sticker_no }}</td>
                                @endif
                            </tr>
                             @empty
                             <tr><td colspan="{{ $userType === 'guest' ? 4 : 7 }}" class="empty-cell">No records found.</td></tr>
                             @endforelse
                         </tbody>
                     </table>
                    </div>

                     <div class="pagination-row">
                         <span class="showing-text">Showing {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} of {{ $records->total() }} results</span>
                         <div class="pagination">
                             @if($records->onFirstPage())
                                 <span class="page-btn disabled"><i class="fa-solid fa-chevron-left"></i></span>
                             @else
                                 <a href="{{ $records->previousPageUrl() }}" class="page-btn"><i class="fa-solid fa-chevron-left"></i></a>
                             @endif
                             <span class="page-num active">{{ $records->currentPage() }}</span>
                             @if($records->hasMorePages())
                                 <a href="{{ $records->nextPageUrl() }}" class="page-btn"><i class="fa-solid fa-chevron-right"></i></a>
                             @else
                                 <span class="page-btn disabled"><i class="fa-solid fa-chevron-right"></i></span>
                             @endif
                         </div>
                     </div>
                </div>
            </div>
        </main>
    </div>

    {{-- ===== BOTTOM NAV ===== --}}
    <nav class="guard-nav">
        <a href="{{ route('guard.records') }}" class="active"><i class="fa-solid fa-folder"></i><span>Manage Records</span></a>
        <a href="{{ route('guard.scan_qr') }}"><i class="fa-solid fa-qrcode"></i><span>Scan QR Code</span></a>
        <a href="{{ route('guard.frames') }}"><i class="fa-solid fa-eye"></i><span>Captured Frames</span></a>
        <a href="{{ route('guard.password') }}"><i class="fa-solid fa-key"></i><span>Account</span></a>
    </nav>

    <script>
        function updateDateTime() {
            const now = new Date();
            document.getElementById('date').textContent = now.toLocaleDateString('en-US', { weekday:'long', year:'numeric', month:'numeric', day:'numeric' });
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
    </script>

</body>
</html>
