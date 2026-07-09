<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Flagged Entries</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css'])
</head>
<body>

    {{-- Header --}}
    <div class="header">
        <div class="logo">
            <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
        </div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <div class="univ-tag">The National Engineering University</div>
            <p>Logging Automation for Gate-entry Data Acquisition System | Admin Panel</p>
        </div>
        <div class="header-right">
            @include('partials.admin_sidebar_toggle')
            <div class="datetime">
                <span id="date"></span><br><span id="time"></span>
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

        {{-- Sidebar --}}
@include('partials.admin_sidebar')

        {{-- Main Content --}}
        <div class="main-content">
            <div class="records-panel">

            <h2 class="page-title">Flagged Entries</h2>

            @if(session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif

            {{-- Search & Filter --}}
            <form method="GET" action="{{ route('admin.flagged_entries') }}" class="filters">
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
                            <label>Filter by Date:</label>
                            <div class="select-wrapper">
                                <i class="fa-solid fa-calendar-days"></i>
                                <input type="date" name="date" value="{{ request('date') }}">
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            {{-- Table --}}
            <div class="table-section">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>SR Code</th>
                            <th>Full Name</th>
                            <th>Dept.</th>
                            <th>Vehicle Type</th>
                            <th>Flag Reason</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($flagged as $entry)
                        <tr>
                            <td>{{ $entry->sr_code }}</td>
                            <td>{{ $entry->full_name }}</td>
                            <td>{{ $entry->department }}</td>
                            <td>{{ $entry->vehicle_type }}</td>
                            <td>{{ $entry->flag_reason }}</td>
                            <td class="actions">
                                <form method="POST" action="{{ route('admin.flagged_entries.unflag', $entry->id) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn-edit" title="Unflag">
                                        <i class="fa-solid fa-flag"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="empty-cell">No flagged entries found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>

                {{-- Pagination --}}
                <div class="pagination-row">
                    <span class="showing-text">
                        Showing {{ $flagged->firstItem() }}–{{ $flagged->lastItem() }} of {{ $flagged->total() }} results
                    </span>
                    <div class="pagination">
                        @if($flagged->onFirstPage())
                            <span class="page-btn disabled">&lt; Previous Page</span>
                        @else
                            <a href="{{ $flagged->previousPageUrl() }}" class="page-btn">&lt; Previous Page</a>
                        @endif

                        @foreach($flagged->getUrlRange(1, $flagged->lastPage()) as $page => $url)
                            @if($page == $flagged->currentPage())
                                <span class="page-num active">{{ $page }}</span>
                            @elseif($page == 1 || $page == $flagged->lastPage() || abs($page - $flagged->currentPage()) <= 1)
                                <a href="{{ $url }}" class="page-num">{{ $page }}</a>
                            @elseif(abs($page - $flagged->currentPage()) == 2)
                                <span class="page-ellipsis">...</span>
                            @endif
                        @endforeach

                        @if($flagged->hasMorePages())
                            <a href="{{ $flagged->nextPageUrl() }}" class="page-btn">Next Page &gt;</a>
                        @else
                            <span class="page-btn disabled">Next Page &gt;</span>
                        @endif
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        function updateDateTime() {
            const now = new Date();
            document.getElementById('date').textContent = now.toLocaleDateString('en-US', { weekday:'long', year:'numeric', month:'numeric', day:'numeric' });
            document.getElementById('time').textContent = now.toLocaleTimeString('en-US');
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);
    </script>

</body>
</html>