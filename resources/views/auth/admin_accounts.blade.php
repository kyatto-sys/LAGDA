{{--
    ADMIN PAGE: List of ALL students with vehicles (10 per page, searchable). Here the admin can log into a student's account or delete/activate/deactivate it.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Manage Account</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css', 'resources/js/auto_refresh.js'])
</head>
<body>

<div class="header">
    <div class="header-left">
        <div class="logo"><img src="{{ Vite::asset('resources/assets/logo.png') }}" alt="BatStateU Logo"></div>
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
        <div class="datetime"><span id="date"></span><br><span id="time"></span></div>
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
                        <input type="text" name="search" placeholder="Search" value="{{ request('search') }}" class="live-search-input">
                    </div>
                    <button type="submit" class="btn-search">Search</button>
                </div>
            </form>

            <div class="table-section" id="accounts-table" data-refresh>
                <div class="table-scroll">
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
                        @forelse($users ?? [] as $user)
                        @php
                            $stickers = $user->vehicles->pluck('sticker_number')->filter()->implode(' / ');
                            $firstVehicle = $user->vehicles->first();
                        @endphp
                        <tr class="clickable-row" data-url="{{ route('admin.manage_accounts.show', $user) }}">
                            <td>{{ $user->name ?? '—' }}</td>
                            <td>{{ $user->email ?? '—' }}</td>
                            <td>{{ $stickers ?: '—' }}</td>
                            <td>{{ $firstVehicle?->created_at?->format('F d, Y') }}</td>
                            <td>{{ $firstVehicle?->valid_until?->format('F d, Y') ?? '—' }}</td>
                            <td class="row-actions">
                                @if($user->is_active)
                                    <form method="POST" action="{{ route('admin.manage_accounts.deactivate', $user) }}" class="inline-form">
                                        @csrf
                                        <button type="submit" class="btn-deactivate">DEACTIVATE</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.manage_accounts.activate', $user) }}" class="inline-form">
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
                </div>

                @if(method_exists($users, 'firstItem'))
                <div class="pagination-row">
                    <span class="showing-text">
                        Showing {{ $users->firstItem() }}–{{ $users->lastItem() }} of {{ $users->total() }} results
                    </span>
                    <div class="pagination">
                        @if($users->onFirstPage())
                            <span class="page-btn disabled"><i class="fa-solid fa-chevron-left"></i></span>
                        @else
                            <a href="{{ $users->previousPageUrl() }}" class="page-btn"><i class="fa-solid fa-chevron-left"></i></a>
                        @endif

                        <span class="page-num active">{{ $users->currentPage() }}</span>

                        @if($users->hasMorePages())
                            <a href="{{ $users->nextPageUrl() }}" class="page-btn"><i class="fa-solid fa-chevron-right"></i></a>
                        @else
                            <span class="page-btn disabled"><i class="fa-solid fa-chevron-right"></i></span>
                        @endif
                    </div>
                </div>
                @endif
            </div>

        </div>
    </div>
</div>

@include('partials.admin_reset_filters')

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