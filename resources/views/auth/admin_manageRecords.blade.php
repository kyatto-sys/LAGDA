{{--
    ADMIN PAGE: The record of ALL entry records (student or guest) — with search, date filter, edit/delete, and EXPORT TO CSV button.
--}}
{{-- resources/views/admin/manage_records.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Manage Records</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css', 'resources/js/auto_refresh.js'])
</head>
<body>

{{-- Header --}}
<div class="header">
    <div class="header-left">
        <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo"></div>
        <div class="header-text">
            <h1>Batangas State University - JPLPC Malvar</h1>
            <div class="univ-tag">The National Engineering University</div>
            <p>Logging Automation for Gate-entry Data Acquisition System | Admin Panel</p>
        </div>
    </div>
    <div class="header-right">
        @include('partials.admin_sidebar_toggle')
        <div class="user-info">
            <div class="user-avatar"><i class="fa-solid fa-circle-user"></i></div>
            <div class="user-name">Hello<br><strong>{{ auth('admin')->user()->name ?? 'Admin' }}!</strong></div>
        </div>
        <div class="datetime">
            <span id="date"></span><br><span id="time"></span>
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

        <h2 class="page-title">Logged Entry Records</h2>

        @if(session('success'))
            <div class="alert-success">{{ session('success') }}</div>
        @endif

        {{-- Search & Filter --}}
        <form method="GET" action="{{ route('admin.manage_records') }}" class="filters-row">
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
                            <a href="{{ route('admin.manage_records', request()->except(['date', 'page'])) }}"
                               class="filter-reset" title="Show all dates"><i class="fa-solid fa-xmark"></i> All dates</a>
                        @endif
                    </div>
                </div>

                <a href="{{ route('admin.manage_records.export', request()->query()) }}" class="btn-export">
                    <i class="fa-solid fa-file-export"></i> Export CSV
                </a>
            </div>

            {{-- Student / Guest toggle --}}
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
        </form>

       {{-- Table --}}
<div class="table-section" id="records-table" data-refresh>
    <div class="table-scroll">
    <table class="data-table">
        <thead>
            <tr>
                @if($userType === 'guest')
                    <th>Full Name</th>
                    <th>QR Code</th>
                    <th>Entry Date</th>
                    <th>Entry Time</th>
                @else
                    <th>SR Code</th>
                    <th>Full Name</th>
                    <th>Dept.</th>
                    <th>Plate Number</th>
                    <th>Entry Date</th>
                    <th>Entry Time</th>
                    <th>Sticker No. & Validity</th>
                    <th>Status</th>
                    <th>Actions</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($records as $record)
            <tr>
                @if($userType === 'guest')
                    <td>{{ $record->full_name }}</td>
                    <td>{{ $record->qr_code }}</td>
                    <td>{{ $record->entry_date->format('F d, Y') }}</td>
                    <td>{{ \Carbon\Carbon::parse($record->entry_time)->format('h:i:s A') }}</td>
                @else
                    <td>{{ $record->sr_code }}</td>
                    <td>{{ $record->full_name }}</td>
                    <td>{{ $record->dept }}</td>
                    <td>{{ $record->plate_number ?? '—' }}</td>
                    <td>{{ $record->entry_date->format('F d, Y') }}</td>
                    <td>{{ \Carbon\Carbon::parse($record->entry_time)->format('h:i:s A') }}</td>
                    <td>{{ $record->sticker_no }} — {{ $record->sticker_validity }}</td>
                    <td>
                        @if($record->flag_reason)
                            <span class="flag-chip flag-{{ \Illuminate\Support\Str::slug($record->flag_reason, '-') }}">{{ $record->flag_reason }}</span>
                        @else
                            <span style="color:#16a34a;font-size:11px;">Normal</span>
                        @endif
                    </td>
                    <td class="actions">
                        <a href="{{ route('admin.manage_records.edit', $record) }}" class="btn-edit">
                            <i class="fa-solid fa-pen"></i>
                        </a>
                        <form method="POST" action="{{ route('admin.manage_records.destroy', $record) }}"
                              onsubmit="return confirm('Delete this record?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-delete">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    </td>
                @endif
            </tr>
            @empty
            <tr>
                <td colspan="{{ $userType === 'guest' ? 4 : 9 }}" class="empty-cell">
                    No records found.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    </div>

    {{-- Pagination --}}
    <div class="pagination-row">
        <span class="showing-text">
            Showing {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} of {{ $records->total() }} results
        </span>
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
</div>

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