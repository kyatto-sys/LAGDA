{{--
    GUARD PAGE: List of FLAGGED entries (issues with entry — expired sticker, invalid, etc.) with search/date filter.

    VIEW ONLY: the guard sees the same flagged list the admin sees so they
    know who was flagged at the gate, but there is no unflag control here.
    Only the admin can unflag an entry — this page carries no unflag button,
    no modal, no form, and no route on the guard side that could do it.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Flagged Entries</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css'])
    @vite(['resources/css/guard_responsive.css'])
</head>
<body>

    {{-- ===== MOBILE HEADER ===== --}}
    <div class="header guard-mobile-header">
        <div class="header-left">
            <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU"></div>
            <div class="header-text">
                <h1>Batangas State University</h1>
                <div class="univ-tag">The National Engineering University</div>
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
                <h1>Batangas State University</h1>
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
                <span id="date"></span><br>
                <span id="time"></span>
            </div>
            <form method="POST" action="{{ route('guard.logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>

    <div class="layout">

@include('partials.guard_sidebar')

        <div class="main-content">
            <div class="records-panel">

                <h2 class="page-title">Flagged Entries</h2>

                @if(session('success'))
                    <div class="alert-success">{{ session('success') }}</div>
                @endif

                {{-- Search & Filter --}}
                <form method="GET" action="{{ route('guard.flagged') }}" class="filters-row">
                    <div class="filters-left">
                        <div class="search-wrapper">
                            <input type="text" name="search" placeholder="Search" value="{{ request('search') }}" class="live-search-input">
                        </div>
                        <button type="submit" class="btn-search">Search</button>
                    </div>

                    <div class="filters-right">
                        <div class="filter-group">
                            <label>Filter by Date:</label>
                            <div class="filter-date-row">
                                <div class="select-wrapper">
                                    <i class="fa-solid fa-calendar-days"></i>
                                    <input type="date" name="date" value="{{ $selectedDate ?? '' }}"
                                           max="{{ \Carbon\Carbon::today()->toDateString() }}"
                                           onchange="this.form.submit()">
                                </div>
                                @if(!empty($selectedDate))
                                    <a href="{{ route('guard.flagged', request()->except(['date', 'page'])) }}"
                                       class="filter-reset" title="Show all dates"><i class="fa-solid fa-xmark"></i> All dates</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </form>

                {{-- Table — no Actions column: the guard cannot unflag. --}}
                <div class="table-section">
                    <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>SR Code</th>
                                <th>Full Name</th>
                                <th>Dept.</th>
                                <th>Vehicle Type</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Flag Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($flagged as $entry)
                            <tr>
                                <td>{{ $entry->sr_code }}</td>
                                <td>{{ $entry->full_name }}</td>
                                <td>{{ $entry->department }}</td>
                                <td>{{ $entry->vehicle_type }}</td>
                                <td>{{ $entry->scanned_at->format('M d, Y') }}</td>
                                <td>{{ $entry->scanned_at->format('h:i:s A') }}</td>
                                <td>{{ $entry->flag_reason }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="empty-cell">No flagged entries found.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>

                    {{-- Pagination --}}
                    <div class="pagination-row">
                        <span class="showing-text">
                            Showing {{ $flagged->firstItem() ?? 0 }}–{{ $flagged->lastItem() ?? 0 }} of {{ $flagged->total() }} results
                        </span>
                        <div class="pagination">
                            @if($flagged->onFirstPage())
                                <span class="page-btn disabled"><i class="fa-solid fa-chevron-left"></i></span>
                            @else
                                <a href="{{ $flagged->previousPageUrl() }}" class="page-btn"><i class="fa-solid fa-chevron-left"></i></a>
                            @endif

                            <span class="page-num active">{{ $flagged->currentPage() }}</span>

                            @if($flagged->hasMorePages())
                                <a href="{{ $flagged->nextPageUrl() }}" class="page-btn"><i class="fa-solid fa-chevron-right"></i></a>
                            @else
                                <span class="page-btn disabled"><i class="fa-solid fa-chevron-right"></i></span>
                            @endif
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- ===== BOTTOM NAV (mobile) ===== --}}
    <nav class="guard-nav">
        <a href="{{ route('guard.records') }}"><i class="fa-solid fa-folder"></i><span>Manage Records</span></a>
        <a href="{{ route('guard.scan_qr') }}"><i class="fa-solid fa-qrcode"></i><span>Scan QR Code</span></a>
        <a href="{{ route('guard.flagged') }}" class="active"><i class="fa-solid fa-flag"></i><span>Flagged</span>
            @if(($flaggedCount ?? 0) > 0)
            <span class="guard-nav-badge">{{ $flaggedCount }}</span>
            @endif
        </a>
        <a href="{{ route('guard.frames') }}"><i class="fa-solid fa-camera"></i><span>Frames</span></a>
    </nav>

    <script>
        // A refreshed page comes back to the default view: any date filter (and
        // the page number it created) is dropped from the URL, so reloading the
        // page always shows every date again. Normal navigation keeps the filter.
        (function () {
            try {
                var nav = performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
                if (!nav || nav.type !== 'reload') return;
                var url = new URL(window.location.href);
                if (!url.searchParams.has('date')) return;
                url.searchParams.delete('date');
                url.searchParams.delete('page');
                window.location.replace(url.toString());
            } catch (e) {}
        })();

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
    </script>

</body>
</html>