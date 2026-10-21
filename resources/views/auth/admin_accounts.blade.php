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
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css', 'resources/js/auto_refresh.js', 'resources/js/live_search.js'])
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

            <form method="GET" action="{{ route('admin.manage_accounts') }}" class="filters-row list-toolbar">
                {{-- The chosen view survives the Search button (it is a
                     submit of this same form); a toggle button below
                     re-declares it and, sitting later in the form, wins. --}}
                <input type="hidden" name="view" value="{{ request('view', 'all') }}">
                <div class="filters-left">
                    <div class="search-wrapper">
                        <input type="text" name="search" placeholder="Search" value="{{ request('search') }}" class="live-search-input">
                    </div>
                    <button type="submit" class="btn-search btn-search--icon" title="Search" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>

                {{-- All / Expired — the same .type-toggle as Manage Records
                     and Flagged: filter the list to accounts holding at
                     least one expired vehicle. --}}
                <div class="type-toggle">
                    <button type="submit" name="view" value="all"
                        class="toggle-btn {{ request('view') === 'expired' ? '' : 'active' }}">
                        <i class="fa-solid fa-users"></i> All Accounts
                    </button>
                    <button type="submit" name="view" value="expired"
                        class="toggle-btn {{ request('view') === 'expired' ? 'active' : '' }}"
                        title="Accounts holding at least one expired vehicle — the account itself is not expired">
                        <i class="fa-solid fa-clock"></i> Expired Vehicles
                    </button>
                </div>
            </form>

            <div class="table-section" id="accounts-table" data-refresh>
                <div class="table-scroll table-scroll--accounts">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="row-num">#</th>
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
                            // Every vehicle's own registration date and
                            // expiry, oldest first like the sticker column
                            // they mirror — so a second vehicle is a second
                            // date, and a lapsed one is marked red in its
                            // own right (never the row, never the account).
                            $expiries = $user->vehicles->map(fn ($v) => [
                                'date'    => $v->valid_until?->format('F d, Y'),
                                'expired' => $v->isExpired(),
                            ]);
                        @endphp
                        <tr class="clickable-row" data-url="{{ route('admin.manage_accounts.show', $user) }}">
                            <td class="row-num">{{ $loop->iteration }}</td>
                            <td>
                                {{-- The student's own photo, beside their name: a
                                     square thumbnail, with the first letter
                                     standing in for an account that has not
                                     finished its setup and has no photo yet. --}}
                                <div class="account-cell">
                                    <span class="account-avatar">
                                        @if($user->photo)
                                            <img src="{{ asset('storage/' . $user->photo) }}" alt="">
                                        @else
                                            {{ \Illuminate\Support\Str::of((string) ($user->name ?? '?'))->trim()->substr(0, 1)->upper() }}
                                        @endif
                                    </span>
                                    <span class="account-name">{{ $user->name ?? '—' }}</span>
                                </div>
                            </td>
                            <td>{{ $user->email ?? '—' }}</td>
                            <td>
                                {{-- Sticker, per vehicle, in the SAME order as the
                                     dates column beside it — only a lapsed
                                     vehicle goes red, so a row with one expired
                                     and one valid sticker reads as a partially
                                     lapsed VEHICLE, never as an expired account. --}}
                                @forelse($user->vehicles as $v)
                                    @if(!$loop->first) / @endif
                                    <span class="{{ $v->isExpired() ? 'is-expired' : '' }}">{{ $v->sticker_number ?? '—' }}</span>
                                @empty
                                    —
                                @endforelse
                            </td>
                            <td>
                                {{-- Every vehicle's own registration date, in
                                     the SAME order as the sticker and expiry
                                     columns beside it — the old cell showed
                                     only the first vehicle's date, hiding a
                                     second vehicle's registration entirely. --}}
                                @forelse($user->vehicles as $v)
                                    @if(!$loop->first) / @endif
                                    {{ $v->created_at?->format('F d, Y') ?? '—' }}
                                @empty
                                    —
                                @endforelse
                            </td>
                            <td>
                                @if($expiries->isEmpty())
                                    —
                                @else
                                    @foreach ($expiries as $i => $exp)
                                        @if($i > 0) / @endif
                                        {{-- The lapsed mark is the RED TEXT
                                             itself — the clock badge that
                                             used to sit beside it is gone. --}}
                                        <span class="{{ $exp['expired'] ? 'is-expired' : '' }}">{{ $exp['date'] ?? '—' }}</span>
                                    @endforeach
                                @endif
                            </td>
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
                            <td colspan="7" class="empty-cell">No accounts found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>

        </div>
    </div>
</div>

@include('partials.admin_reset_filters')

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // DELEGATED on the document: live refresh swaps the table body
        // every few seconds — a listener bound to a row that has since
        // been replaced would leave every NEW row unclickable.
        document.addEventListener('click', function(e) {
            const row = e.target.closest('.clickable-row');
            if (!row) return;
            if (e.target.closest('.row-actions')) return;
            window.location = row.dataset.url;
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

@include('partials.live_refresh')

</body>
</html>