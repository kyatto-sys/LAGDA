{{--
    ADMIN PAGE: List of FLAGGED entries (issues with entry — expired sticker, invalid, etc.) with search/date filter and unflag button.
--}}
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
        <div class="header-left">
            <div class="logo">
                <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
            </div>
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

            <h2 class="page-title">Flagged Entries</h2>

            {{-- Two kinds of warning reach this page, and they are kept apart on
                 purpose. An entry flag is a judgement about a row of data; a
                 frame warning is a guard pointing at a photograph. They have no
                 fields in common, so they are two tables rather than one table
                 with half its cells blank. --}}
            <p class="page-subtitle">
                Two kinds of warning land here — a student who went back in
                through the gate too soon, and a photograph a guard wants an
                admin to look at. They are listed separately.
            </p>

            @if(session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif

            {{-- Search & Filter --}}
            <form method="GET" action="{{ route('admin.flagged_entries') }}" class="filters-row">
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
                                    <a href="{{ route('admin.flagged_entries', request()->except(['date', 'page'])) }}"
                                       class="filter-reset" title="Show all dates"><i class="fa-solid fa-xmark"></i> All dates</a>
                                @endif
                            </div>
                        </div>
                    </div>
            </form>

            {{-- Table 1: entry flags (a rapid re-entry and anything the log itself
                     raises). The search box belongs to this table alone — it
                     looks for a name or an SR code, and a photograph has
                     neither. The date filter applies to both tables. --}}
            <h3 class="section-heading">
                <i class="fa-solid fa-flag"></i>
                Entry Flags
                <span class="section-count">{{ $flagged->total() }}</span>
            </h3>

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
                            <td>{{ $entry->scanned_at->format('M d, Y') }}</td>
                            <td>{{ $entry->scanned_at->format('h:i:s A') }}</td>
                            <td>{{ $entry->flag_reason }}</td>
                            <td class="actions">
                                <button type="button" class="btn-edit" title="Unflag"
                                    onclick="openUnflagModal({{ $entry->id }}, '{{ addslashes($entry->full_name) }}')">
                                    <i class="fa-solid fa-flag"></i>
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="empty-cell">No flagged entries found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>

                {{-- Pagination --}}
                <div class="pagination-row">
                    <span class="showing-text">
                        Showing {{ $flagged->firstItem() }}–{{ $flagged->lastItem() }} of {{ $flagged->total() }} results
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

            {{-- Table 2: the warnings a guard raised on captured photographs.

                     No unflag button here, and that is deliberate. Clearing an
                     entry flag is a note-taking act — "I have seen this row".
                     Clearing a frame warning would be undoing a guard's
                     judgement about a photograph, which is the one thing the
                     guard panel is for and the one thing the admin does not do.
                     The guard takes it back from their own page. --}}
            <h3 class="section-heading">
                <i class="fa-solid fa-camera"></i>
                Frame Warnings
                <span class="section-count">{{ count($frameWarnings) }}</span>
            </h3>

            <div class="table-section">
                <div class="table-scroll">
                <table class="data-table frame-warning-table">
                    <thead>
                        <tr>
                            <th>Photo</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Warning</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($frameWarnings as $frame)
                        <tr>
                            {{-- The photograph leads, because it is the whole of
                                 what a guard is pointing at. Thumbnail is
                                 linked too: on a phone that is the thing you
                                 actually tap. --}}
                            <td class="fw-photo">
                                <a href="{{ route('admin.captured_frames', request()->only('date')) }}"
                                   title="Open Captured Frames">
                                    <img src="{{ asset('storage/' . $frame->image_path) }}"
                                         alt="Captured frame" loading="lazy">
                                </a>
                            </td>
                            <td>{{ $frame->captured_date?->format('M d, Y') ?? '—' }}</td>
                            <td>{{ $frame->captured_time ? \Carbon\Carbon::parse($frame->captured_time)->format('h:i:s A') : '—' }}</td>
                            {{-- A photograph has no reason string of its own:
                                 the warning IS the reason, so the column says
                                 who raised it and when. --}}
                            <td>
                                <span class="fw-by">{{ $frame->flagged_by ?: 'Guard' }}</span>
                                <span class="fw-when">raised {{ $frame->flagged_at->format('M d, Y h:i A') }}</span>
                            </td>
                            <td class="actions">
                                <a class="btn-edit"
                                   href="{{ route('admin.captured_frames', request()->only('date')) }}"
                                   title="View this photo"><i class="fa-solid fa-eye"></i></a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="empty-cell">
                                {{ $selectedDate
                                    ? 'No frame warnings on this date.'
                                    : 'No frame warnings yet. A guard raises one from the full-size view on the Captured Frames page.' }}
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>

        </div>
    </div>

    {{-- Unflag Confirmation Modal --}}
    <div class="modal-overlay" id="unflagModal">
        <div class="modal-box">
            <h3>Unflag Entry</h3>
            <p>Are you sure you want to unflag <strong id="unflagName"></strong>?</p>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeUnflagModal()">Cancel</button>
                <button type="button" class="btn-confirm-unflag" onclick="submitUnflag()">Confirm</button>
            </div>
        </div>
    </div>

    <form id="unflagForm" method="POST" style="display:none;">
        @csrf @method('PATCH')
    </form>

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

        var currentUnflagId = null;

        function openUnflagModal(id, name) {
            currentUnflagId = id;
            document.getElementById('unflagName').textContent = name;
            document.getElementById('unflagModal').classList.add('active');
        }

        function closeUnflagModal() {
            document.getElementById('unflagModal').classList.remove('active');
            currentUnflagId = null;
        }

        function submitUnflag() {
            var form = document.getElementById('unflagForm');
            form.action = '{{ url("admin/flagged") }}/' + currentUnflagId + '/unflag';
            form.submit();
        }

        document.getElementById('unflagModal').addEventListener('click', function(e) {
            if (e.target === this) closeUnflagModal();
        });
    </script>

</body>
</html>
