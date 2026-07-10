<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Manage Account</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css'])
</head>
<body>

<div class="header">
    <div class="logo"><img src="{{ Vite::asset('resources/assets/logo.png') }}" alt="BatStateU Logo"></div>
    <div class="header-text">
        <h1>Batangas State University</h1>
        <div class="univ-tag">The National Engineering University</div>
        <p>Logging Automation for Gate-entry Data Acquisition System | Admin Panel</p>
    </div>
    <div class="header-right">
        @include('partials.admin_sidebar_toggle')
        <div class="datetime"><span id="date"></span><br><span id="time"></span></div>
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

@include('partials.admin_sidebar')

    <div class="main-content">
        <div class="accounts-panel">

            <h2 class="page-title">Manage Account</h2>

            @if(session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert-error">{{ session('error') }}</div>
            @endif

            <form method="GET" action="{{ route('admin.manage_accounts') }}" class="filters-row">
                <div class="filters-left">
                    <div class="search-wrapper">
                        <input type="text" name="search" placeholder="Search" value="{{ request('search') }}">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </div>
                    <button type="submit" class="btn-search">Search</button>
                </div>
            </form>

            <div class="table-section">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>G-Suite Account</th>
                            <th>Sticker No.</th>
                            <th>Registration Date</th>
                            <th>Expiration Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vehicles ?? [] as $vehicle)
                        @php $u = $vehicle->user; @endphp
                        <tr class="clickable-row" data-url="{{ route('admin.manage_accounts.show', $u) }}">
                            <td>{{ $u->name ?? '—' }}</td>
                            <td>{{ $u->email ?? '—' }}</td>
                            <td>{{ $vehicle->sticker_number ?? '—' }}</td>
                            <td>{{ $vehicle->created_at?->format('F d, Y') }}</td>
                            <td>{{ $vehicle->valid_until?->format('F d, Y') ?? '—' }}</td>
                            <td class="row-actions">
                                @if($u && $u->is_active)
                                    <form method="POST" action="{{ route('admin.manage_accounts.deactivate', $u) }}" class="inline-form">
                                        @csrf
                                        <button type="submit" class="btn-deactivate">DEACTIVATE</button>
                                    </form>
                                @elseif($u)
                                    <form method="POST" action="{{ route('admin.manage_accounts.activate', $u) }}" class="inline-form">
                                        @csrf
                                        <button type="submit" class="btn-activate">ACTIVATE</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="empty-cell">No accounts found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>

                @if(method_exists($vehicles, 'firstItem'))
                <div class="pagination-row">
                    <span class="showing-text">
                        Showing {{ $vehicles->firstItem() }}–{{ $vehicles->lastItem() }} of {{ $vehicles->total() }} results
                    </span>
                    <div class="pagination">
                        @if($vehicles->onFirstPage())
                            <span class="page-btn disabled">&lt; Previous Page</span>
                        @else
                            <a href="{{ $vehicles->previousPageUrl() }}" class="page-btn">&lt; Previous Page</a>
                        @endif

                        @foreach($vehicles->getUrlRange(1, $vehicles->lastPage()) as $page => $url)
                            @if($page == $vehicles->currentPage())
                                <span class="page-num active">{{ $page }}</span>
                            @elseif($page == 1 || $page == $vehicles->lastPage() || abs($page - $vehicles->currentPage()) <= 1)
                                <a href="{{ $url }}" class="page-num">{{ $page }}</a>
                            @elseif(abs($page - $vehicles->currentPage()) == 2)
                                <span class="page-ellipsis">...</span>
                            @endif
                        @endforeach

                        @if($vehicles->hasMorePages())
                            <a href="{{ $vehicles->nextPageUrl() }}" class="page-btn">Next Page &gt;</a>
                        @else
                            <span class="page-btn disabled">Next Page &gt;</span>
                        @endif
                    </div>
                </div>
                @endif
            </div>

        </div>
    </div>
</div>

<style>
    .clickable-row { cursor: pointer; }
    .clickable-row:hover { background: #f5f0f0 !important; }
    .row-actions { pointer-events: none; }
    .row-actions form, .row-actions button { pointer-events: auto; }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.clickable-row').forEach(function(row) {
            row.addEventListener('click', function(e) {
                if (e.target.closest('.row-actions')) return;
                window.location = this.dataset.url;
            });
        });

        document.querySelectorAll('.row-actions form').forEach(function(form) {
            form.addEventListener('click', function(e) {
                e.stopPropagation();
            });
        });
    });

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