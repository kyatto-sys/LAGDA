{{-- resources/views/admin/manage_records.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Manage Records</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css'])
</head>
<body>

{{-- Header --}}
<div class="header">
    <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo"></div>
    <div class="header-text">
        <h1>Batangas State University</h1>
        <p>Logging Automation for Gate-entry Data Acquisition System | Admin Panel</p>
    </div>
    <div class="header-right">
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
    <div class="sidebar">
        <div class="sidebar-top">
            <div class="sidebar-group-label">Reports</div>
            <ul>
                <li><a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-chart-simple"></i><span>Monthly Summary</span></a></li>
            </ul>
            <div class="sidebar-divider"></div>
            <div class="sidebar-group-label">Records</div>
            <ul>
                <li class="active"><a href="{{ route('admin.manage_records') }}"><i class="fa-solid fa-address-card"></i><span>Manage Records</span></a></li>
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

    {{-- Main Content --}}
    <div class="main-content">
        <div class="records-panel">

        <h2 class="page-title">Logged Entry Records</h2>

        @if(session('success'))
            <div class="alert-success">{{ session('success') }}</div>
        @endif

        {{-- Search & Filter --}}
        <form method="GET" action="{{ route('admin.manage_records') }}" class="filters-row" style="margin-bottom:20px;">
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

                <a href="{{ route('admin.manage_records.export', request()->query()) }}" class="btn-export">
                    <i class="fa-solid fa-file-export"></i> Export CSV
                </a>
            </div>
        </form>

       {{-- Table --}}
<div class="table-section">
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
                    <th>Vehicle Type</th>
                    <th>Entry Date</th>
                    <th>Entry Time</th>
                    <th>Entry Status</th>
                    <th>Sticker No. & Validity</th>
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
                    <td>{{ $record->entry_time }}</td>
                @else
                    <td>{{ $record->sr_code }}</td>
                    <td>{{ $record->full_name }}</td>
                    <td>{{ $record->dept }}</td>
                    <td>{{ $record->vehicle_type }}</td>
                    <td>{{ $record->entry_date->format('F d, Y') }}</td>
                    <td>{{ $record->entry_time }}</td>
                    <td>{{ $record->entry_status }}</td>
                    <td>{{ $record->sticker_no }} — {{ $record->sticker_validity }}</td>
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
                <td colspan="{{ $userType === 'guest' ? 4 : 9 }}"
                    style="text-align:center; padding: 24px; color: #999;">
                    No records found.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Pagination --}}
    <div class="pagination-row">
        <span class="showing-text">
            Showing {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} of {{ $records->total() }} results
        </span>
        <div class="pagination">
            @if($records->onFirstPage())
                <span class="page-btn disabled">&lt; Previous Page</span>
            @else
                <a href="{{ $records->previousPageUrl() }}" class="page-btn">&lt; Previous Page</a>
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
                <a href="{{ $records->nextPageUrl() }}" class="page-btn">Next Page &gt;</a>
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