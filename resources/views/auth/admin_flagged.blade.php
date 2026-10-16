{{--
    ADMIN PAGE: Everything on this page wants a second look, in two tabs.

    Entry Flags — students. A rapid re-entry and a student turned away at the
    gate are the same columns about the same person, so they are one list,
    ordered together, with the reason string saying which it was. Plus a CSV
    export of exactly what the list shows.

    Frame Warnings — photographs a guard has raised a warning on. A guard
    pointing at a picture is not a row of data and cannot be made into one:
    no SR code, no name, no department. So it gets its own tab rather than a
    table of mostly-empty cells.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Flagged Entries</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css', 'resources/js/auto_refresh.js', 'resources/js/live_search.js'])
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
            <div class="records-panel flag-page">

            <h2 class="page-title">Flagged Entries</h2>

            

            @if(session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif

            {{-- Search & Filter --}}

            {{-- Everything that controls the list, on one line: search, date,
                 the two tabs and the export. Three stacked rows of full-height
                 controls used to fill the screen before the table showed. --}}
            <div class="list-toolbar">
            <form method="GET" action="{{ route('admin.flagged_entries') }}" class="filters-row">
                {{-- Keeps the tab across a search typed here: the box lives in
                     this form, the tab is chosen by the other one, and a live
                     search that bounced the reader back to the first tab would
                     be filtering and losing their place at once. --}}
                <input type="hidden" name="view" value="{{ $view }}">
                <div class="filters-left">
                        <div class="search-wrapper">
                            <input type="text" name="search" placeholder="Search" value="{{ request('search') }}" class="live-search-input">
                        </div>
                        <button type="submit" class="btn-search btn-search--icon" title="Search" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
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

            {{-- The three lists, one at a time.

                 A tab bar rather than three tables stacked down the page: these
                 share nothing but a heading, and an admin opening this page to
                 answer "did anything happen today" should not scroll past two
                 other kinds of warning to reach the answer.

                 Plain submit buttons inside the filter form, so switching tab
                 keeps the date and the search, the tab is a real URL that can
                 be sent to a colleague, and the whole thing works with no
                 JavaScript at all. --}}
            <form method="GET" action="{{ route('admin.flagged_entries') }}" class="flag-tabs-form" id="flag-tabs" data-refresh>
                @if(request('search'))
                    <input type="hidden" name="search" value="{{ request('search') }}">
                @endif
                @if($selectedDate)
                    <input type="hidden" name="date" value="{{ $selectedDate }}">
                @endif

                <div class="type-toggle">
                    <button type="submit" name="view" value="entries"
                        class="toggle-btn {{ $view === 'entries' ? 'active' : '' }}">
                        <i class="fa-solid fa-flag"></i> Entry Flags
                        <span class="tab-count">{{ $flagged->count() }}</span>
                    </button>
                    <button type="submit" name="view" value="frames"
                        class="toggle-btn {{ $view === 'frames' ? 'active' : '' }}">
                        <i class="fa-solid fa-camera"></i> Frame Warnings
                        <span class="tab-count">{{ count($frameWarnings) }}</span>
                    </button>
                </div>

                {{-- Export. Carries the search and date across, and exports
                     the student list on purpose: photographs have no rows to
                     put in a spreadsheet, and an admin reading a photo needs
                     to see it, not open a file to find out what it was.
                     The button is the same .btn-export as Manage Records — two
                     exports on two pages that look the same must not look
                     different. --}}
                @if($view === 'entries')
                <a href="{{ route('admin.flagged_entries.export', request()->only(['search', 'date'])) }}"
                   class="btn-export">
                    <i class="fa-solid fa-file-export"></i> Export CSV
                </a>
                @endif
            </form>
            </div>

            @if($view === 'entries')
            {{-- Table 1: entry flags —” a possible rapid re-entry, and anything
                     else the entry log itself raises. The search box belongs to
                     this table and to the denied list; a photograph has no name
                     to search for. --}}
            <div class="table-section" id="flagged-entries-table" data-refresh>
                <div class="table-scroll table-scroll--flagged">
                <table class="data-table flagged-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>SR Code</th>
                            <th>Full Name</th>
                            <th>Dept.</th>
                            <th>Vehicle Type</th>
                            <th>Sticker No.</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Flag Reason</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- One list of students. A rapid re-entry and a student
                                 turned away at the gate are the same columns and
                                 the same question —” who, and why —” so they are
                                 one table, ordered together, with the reason
                                 string saying which it was. An admin chasing a
                                 repeated student reads one list and it is the
                                 whole of it.

                                 Not so a gate bypass, which is a different
                                 question again — no scan at all — and has its
                                 own photograph on the other tab rather than a
                                 row here. --}}
                        @forelse($flagged as $row)
                        <tr>
                            {{-- Numbered down the whole list, so a row can be
                                 named out loud — "row 40" — without counting
                                 from the top to find out it is 40. --}}
                            <td class="row-num">{{ $loop->iteration }}</td>
                            <td>{{ $row->sr_code }}</td>
                            <td>{{ $row->full_name }}</td>
                            <td>{{ $row->department ?: '—' }}</td>
                            <td>{{ $row->vehicle_type ?: '—' }}</td>
                            <td>{{ $row->sticker ?: '—' }}</td>
                            <td>{{ $row->when->format('M d, Y') }}</td>
                            <td>{{ $row->when->format('h:i:s A') }}</td>
                            <td><span class="denied-reason flag-{{ \Illuminate\Support\Str::slug($row->flag_reason, '-') }}">{{ $row->flag_reason }}</span></td>
                            {{-- One Unflag on every row. What it clears differs —”
                                 the flag, or the refusal —” so the button is
                                 pointed at whichever endpoint owns this row
                                 rather than at one path for both. --}}
                            <td class="actions">
                                <button type="button" class="btn-edit" title="Unflag"
                                    onclick="openUnflagModal('{{ $row->kind === 'denied'
                                        ? route('admin.flagged_entries.clear_denied', $row->id)
                                        : route('admin.flagged_entries.unflag', $row->id) }}', '{{ addslashes($row->full_name) }}')">
                                    <i class="fa-solid fa-flag"></i>
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td class="empty-cell" colspan="10">Nothing flagged yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>
            @endif

            {{-- Table 2: the warnings a guard raised on captured photographs.
                     A guard pointing at a picture is not a row of data and
                     cannot be made into one: no SR code, no name, no
                     department. It gets its own tab rather than a table of
                     mostly-empty cells. --}}
            @if($view === 'frames')
            <div class="table-section" id="flagged-frames-table" data-refresh>
                <div class="table-scroll">
                <table class="data-table flagged-table frame-warning-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Warning</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($frameWarnings as $frame)
                        <tr>
                            <td class="row-num">{{ $loop->iteration }}</td>
                            <td>{{ $frame->captured_date?->format('M d, Y') ?? '—”' }}</td>
                            <td>{{ $frame->captured_time ? \Carbon\Carbon::parse($frame->captured_time)->format('h:i:s A') : '—”' }}</td>
                            {{-- A photograph carries no reason string of its
                                 own, so what it IS gets said here in words: a
                                 vehicle went past a gate that should have
                                 stopped it. Nothing else. Which guard raised it
                                 is the guard panel's business — this is an
                                 admin's reading list, and a name against a
                                 row tells them nothing they can act on. --}}
                            <td>
                                {{-- The reason wears the same class it wears on
                                 an entry flag, so a gate bypass is one
                                 colour wherever the page says it — this tab
                                 included. --}}
                                <span class="fw-by flag-gate-bypass-no-qr-scan">Gate Bypass</span>
                            </td>
                            <td class="actions">
                                {{-- The photo opens here rather than on the Captured Frames page. An admin
                                     reading a list of warnings is looking at the
                                     one photo in front of them, not browsing a
                                     gallery, and being thrown onto another page
                                     loses their place in the list.
                                     The photo goes on data-attributes and is read
                                     off the button, so a URL with a quote in it
                                     can never break the javascript. --}}
                                <button type="button" class="btn-view-photo"
                                    data-src="{{ asset('storage/' . $frame->image_path) }}"
                                    data-meta="raised {{ $frame->flagged_at->format('M d, Y h:i A') }}"
                                    onclick="openWarnPhoto(this)"
                                    title="View this photo">
                                    <i class="fa-solid fa-eye"></i> View Photo
                                </button>
                                <button type="button" class="btn-edit" title="Unflag"
                                    onclick="openUnflagModal('{{ route('admin.flagged_entries.clear_frame', $frame->id) }}', 'this frame warning')">
                                    <i class="fa-solid fa-flag"></i>
                                </button>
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
            @endif

        </div>
    </div>

    {{-- The warning's photograph, full size.

                     Same shape as the popup on the Captured Frames page on
                     purpose: an X in the corner, the backdrop closes it, Escape
                     closes it. Once there are two photo viewers in this system
                     they have to behave the same way or an admin learns both.
                     Reuses .img-modal-box and .img-modal-close, so the X is
                     the identical control rather than a lookalike. --}}
    <div class="modal-overlay" id="warnPhotoModal">
        <div class="img-modal-box">
            <button type="button" class="img-modal-close" onclick="closeWarnPhoto()" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <h3>Gate Bypass</h3>
            <div class="img-modal-placeholder">
                <img id="warnPhotoSrc" src="" alt="Captured frame" style="max-width:100%;max-height:68vh;">
            </div>
            <p class="warn-photo-meta" id="warnPhotoMeta"></p>
        </div>
    </div>

    {{-- Unflag Confirmation Modal --}}
    <div class="modal-overlay" id="unflagModal">
        <div class="modal-box">
            <h3>Unflag</h3>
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

    @include('partials.admin_reset_filters')

    <script>
        function updateDateTime() {
            const now = new Date();
            document.getElementById('date').textContent = now.toLocaleDateString('en-US', { weekday:'long', year:'numeric', month:'numeric', day:'numeric' });
            document.getElementById('time').textContent = now.toLocaleTimeString('en-US');
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);


        var currentUnflagUrl = null;

        // Takes the URL to POST to rather than an id, because the three tabs
        // clear three different things and each has its own endpoint. Building
        // the path here would put three different shapes of route in one
        // javascript string.
        function openUnflagModal(url, name) {
            currentUnflagUrl = url;
            document.getElementById('unflagName').textContent = name;
            document.getElementById('unflagModal').classList.add('active');
        }

        function closeUnflagModal() {
            document.getElementById('unflagModal').classList.remove('active');
            currentUnflagUrl = null;
        }

        function submitUnflag() {
            var form = document.getElementById('unflagForm');
            form.action = currentUnflagUrl;
            form.submit();
        }

        document.getElementById('unflagModal').addEventListener('click', function(e) {
            if (e.target === this) closeUnflagModal();
        });

        // ---- The warning's photograph ----
        function openWarnPhoto(btn) {
            var img = document.getElementById('warnPhotoSrc');
            img.src = btn.dataset.src;
            document.getElementById('warnPhotoMeta').textContent = btn.dataset.meta || '';
            document.getElementById('warnPhotoModal').classList.add('active');
        }

        function closeWarnPhoto() {
            document.getElementById('warnPhotoModal').classList.remove('active');
            // Cleared so a half-loaded photo is not still sitting in the page
            // behind the next one that opens.
            document.getElementById('warnPhotoSrc').src = '';
        }

        document.getElementById('warnPhotoModal').addEventListener('click', function(e) {
            if (e.target === this) closeWarnPhoto();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeWarnPhoto();
        });
    </script>

</body>
</html>
