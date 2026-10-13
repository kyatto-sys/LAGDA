{{--
    ADMIN PAGE: Images captured by the LAGDA-YOLO camera (captured frames) — with search by camera name and filter by date.
    Layout mirrors the Guard panel: a data table on desktop and a card gallery on mobile.
    Tapping a frame opens it full size; deletion happens from the selection toolbar,
    never from inside the picture itself.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Captured Frames</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    {{-- Roboto is what Google Photos sets its date headings and captions in;
         it only styles this page's gallery, and the layout stands on the
         system fonts if the CDN is unreachable. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap">
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css'])
</head>
<body>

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
                <span id="date"></span><br>
                <span id="time"></span>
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
            <div class="records-panel frames-page">

                <div class="page-title-row">
                    <h2 class="page-title">Captured Frames</h2>
                </div>

                <form method="GET" action="{{ route('admin.captured_frames') }}" class="filters-row">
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
                                    <a href="{{ route('admin.captured_frames') }}" class="filter-reset" title="Show all dates"><i class="fa-solid fa-xmark"></i> All dates</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </form>

                @if(session('success'))
                    <div class="alert-success">{{ session('success') }}</div>
                @endif

                {{-- The floating bar below is the only selection toolbar: it
                     slides in from the bottom edge as soon as a photo is
                     picked, so the delete action is always within reach no
                     matter how far down the timeline the admin is. --}}
                <div class="bulk-float" id="bulkFloat">
                    <span class="bulk-count" id="bulkFloatCount">0 selected</span>
                    <div class="bulk-float-actions">
                        <button type="button" class="bulk-float-clear" onclick="clearSelection()" aria-label="Clear selection" title="Clear selection">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                        <button type="button" class="btn-danger bulk-delete-btn" id="bulkFloatDelete" onclick="openBulkDeleteModal()" disabled>
                            <i class="fa-solid fa-trash-can"></i> Delete (<span id="bulkFloatNum">0</span>)
                        </button>
                    </div>
                </div>

                <div class="table-section frames-section">
                    @if(($frames ?? collect())->isEmpty())
                    <div class="empty-state" style="text-align:center; padding:60px 20px; color:#6b7280;">
                        <i class="fa-solid fa-camera" style="font-size:48px; margin-bottom:16px; display:block; color:#d1d5db;"></i>
                        <p style="font-size:16px; font-weight:600; margin-bottom:4px;">No captured frames yet</p>
                        <p style="font-size:13px;">Frames from the gate camera will appear here once the YOLO system detects violations.</p>
                    </div>
                    @else
                    {{-- Mobile-only table (matches guard panel mobile view) --}}
                    <div class="table-scroll">
                        <table class="data-table frame-mobile-table">
                            <thead>
                                <tr>
                                    <th class="col-check"><input type="checkbox" id="selectAllTable" class="frame-checkbox-all" aria-label="Select all"></th>
                                    <th>Frame</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Camera</th>
                                    <th>Photo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($frames as $frame)
                                @if($frame->image_path && \Storage::disk('public')->exists($frame->image_path))
                                <tr class="{{ $frame->isFlagged() ? 'is-flagged' : '' }}" onclick="openImgModal({{ $frame->id }}, '{{ $frame->captured_date?->format('F d, Y') ?? '—' }}', '{{ asset('storage/' . $frame->image_path) }}')">
                                    <td class="col-check" onclick="event.stopPropagation()"><input type="checkbox" class="frame-checkbox" value="{{ $frame->id }}" aria-label="Select frame {{ $frame->id }}"></td>
                                    <td>
                                        <span class="frame-num">#{{ $framePositions[$frame->id] ?? '' }}</span>
                                        {{-- A phone is shown this table, not the tiles, so the
                                             warning mark laid over the picture has nowhere to
                                             appear and the warning would simply be invisible.
                                             This is that same warning, beside the frame number
                                             where the eye already lands. READ-ONLY, exactly as
                                             the tile's mark is: the guard raises it, the admin
                                             sees who raised it and when. --}}
                                        @if($frame->isFlagged())
                                        <span class="frame-flag-inline"
                                              title="Warning raised by {{ e($frame->flagged_by) }} on {{ $frame->flagged_at->format('F d, Y h:i:s A') }}"
                                              aria-label="Warning raised on this frame">
                                            <i class="fa-solid fa-triangle-exclamation"></i>
                                        </span>
                                        @endif
                                    </td>
                                    <td>{{ $frame->captured_date?->format('F d, Y') ?? '—' }}</td>
                                    <td>{{ $frame->captured_time ? \Carbon\Carbon::parse($frame->captured_time)->format('h:i:s A') : '—' }}</td>
                                    <td>{{ $frame->camera_name ?? 'Gate Camera' }}</td>
                                    <td><span class="view-photo-link"><i class="fa-solid fa-eye"></i> View Photo</span></td>
                                </tr>
                                @endif
                                @empty
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Desktop gallery, Google Photos style: the photos are
                         grouped under the day they were captured, and every
                         tile is the same size — the grid is pure CSS, so the
                         page needs no script to lay itself out. The markup is
                         server-rendered so it is complete without JavaScript. --}}
                    <div class="frame-gallery">
                        @php $frameMonth = null; @endphp
                        @forelse($frameCards as $dayIso => $dayCards)
                            {{-- Each month opens with its own heading, much
                                 larger than the day headings beneath it, so
                                 scrolling from one month into the next is
                                 visible at a glance instead of something you
                                 have to read the dates to notice. --}}
                            @if($dayIso !== 'unknown')
                                @php $monthLabel = \Carbon\Carbon::parse($dayIso)->format('F Y'); @endphp
                                @if($monthLabel !== $frameMonth)
                                    @php $frameMonth = $monthLabel; @endphp
                                    {{-- A month is a heading only: the check
                                         marks live on the days, where the
                                         photos actually are. --}}
                                    <h2 class="frame-month">{{ $monthLabel }}</h2>
                                @endif
                            @endif
                            <section class="frame-day">
                                <h3 class="frame-day-head">
                                    <label class="frame-head-check">
                                        <input type="checkbox" class="frame-day-checkbox" data-day="{{ $dayIso }}" aria-label="Select every photo from {{ $dayIso === 'unknown' ? 'unknown date' : \Carbon\Carbon::parse($dayIso)->format('F j, Y') }}">
                                    </label>
                                    <span class="frame-day-date">{{ $dayIso === 'unknown' ? 'Unknown date' : \Carbon\Carbon::parse($dayIso)->format('l, F j, Y') }}</span>
                                    <span class="frame-day-count">{{ $dayCards->count() }} {{ \Illuminate\Support\Str::plural('photo', $dayCards->count()) }}</span>
                                </h3>
                                <div class="frame-day-grid">
                                    @foreach($dayCards as $card)
                                        @if($card['has_file'])
                                        <div class="frame-card{{ $card['frame']->isFlagged() ? ' is-flagged' : '' }}" onclick="openImgModal({{ $card['frame']->id }}, '{{ $card['frame']->captured_date?->format('F d, Y') ?? '—' }}', '{{ asset('storage/' . $card['frame']->image_path) }}')">
                                            <label class="frame-checkbox-wrap" onclick="event.stopPropagation()">
                                                <input type="checkbox" class="frame-checkbox" value="{{ $card['frame']->id }}" aria-label="Select frame {{ $card['frame']->id }}">
                                            </label>
                                            {{-- THE GUARD'S WARNING, seen from the
                                                 admin side — top right, opposite the
                                                 selection check, so it sits beside
                                                 the picture it belongs to.

                                                 READ-ONLY here. The guard raises it,
                                                 the admin sees who raised it and
                                                 when. Only the guard panel can set
                                                 or clear one. --}}
                                            @if($card['frame']->isFlagged())
                                            <span class="frame-flag"
                                                  title="Warning raised by {{ e($card['frame']->flagged_by) }} on {{ $card['frame']->flagged_at->format('F d, Y h:i:s A') }}"
                                                  aria-label="Warning raised on this frame">
                                                <i class="fa-solid fa-triangle-exclamation"></i>
                                            </span>
                                            @endif
                                            <div class="frame-placeholder">
                                                <img src="{{ asset('storage/' . $card['frame']->image_path) }}" alt="Frame {{ $card['frame']->id }}" loading="lazy">
                                            </div>
                                            <div class="frame-meta">
                                                <span class="fid">Frame #{{ $framePositions[$card['frame']->id] ?? '' }}</span>
                                                <span class="fdatetime">{{ $card['frame']->captured_time ? \Carbon\Carbon::parse($card['frame']->captured_time)->format('h:i:s A') : '—' }}</span>
                                            </div>
                                        </div>
                                        @endif
                                    @endforeach
                                </div>
                            </section>
                        @empty
                            <div class="empty-state" style="text-align:center; padding:40px 20px; color:#6b7280;">No frames found.</div>
                        @endforelse
                    </div>

                    @endif
                </div>

            </div>
        </div>
    </div>

    <div class="modal-overlay" id="imgModal">
        <div class="img-modal-box">
            {{-- An X in the corner rather than a labelled Close button
                 underneath the photo — the same control the guard panel
                 uses, so both panels close a picture the same way. --}}
            <button type="button" class="img-modal-close" onclick="closeImgModal()" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <h3 id="imgModalTitle">Captured Frame</h3>
            <div class="img-modal-nav-wrapper">
                <button type="button" class="img-nav-arrow img-nav-left" onclick="prevFrame()"><i class="fa-solid fa-chevron-left"></i></button>
                <div class="img-modal-placeholder">
                    <img id="imgModalSrc" src="" alt="Captured Frame" style="max-width:100%;max-height:70vh;display:none;">
                    <i class="fa-solid fa-camera" id="imgModalIcon"></i>
                </div>
                <button type="button" class="img-nav-arrow img-nav-right" onclick="nextFrame()"><i class="fa-solid fa-chevron-right"></i></button>
            </div>
            {{-- No Delete down here on purpose. A photo you tapped to look at
                 should not be one stray tap away from being gone, so deleting
                 is done from the selection toolbar on the list instead. --}}
        </div>
    </div>

    {{-- Bulk delete verification popup --}}
    <div class="modal-overlay" id="bulkDeleteModal">
        <div class="img-modal-box" style="background:#fff; border:1px solid #e5e7eb;">
            <h3 style="color:#8B0000;">Delete Captured Frames</h3>
            <p id="bulkDeleteMsg" class="delete-confirm-text">Are you sure you want to delete the selected frames? This action cannot be undone.</p>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeBulkDeleteModal()">Cancel</button>
                <button type="button" class="btn-danger" onclick="confirmBulkDelete()">Delete</button>
            </div>
        </div>
    </div>

    {{-- Hidden form for bulk delete --}}
    <form id="bulkDeleteForm" method="POST" action="{{ route('admin.captured_frames.bulk_destroy') }}" style="display:none;">
        @csrf
        @method('DELETE')
    </form>

    @php
        $framesData = $frames->map(fn($f) => ['id' => $f->id, 'date' => $f->captured_date?->format('F d, Y') ?? '—', 'url' => asset('storage/' . $f->image_path)])->values();
    @endphp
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

        let allFrames = @json($framesData);
        // id => the number shown under the photo. Comes from the server so the
        // modal and the delete confirmation quote the same number the card
        // shows, and the poller refreshes it whenever it rebuilds the gallery.
        let framePositions = @json($framePositions);
        function frameNumber(id) {
            return framePositions[id] != null ? framePositions[id] : '';
        }
        let currentFrameIndex = -1;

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

        let currentImgFrameId = null;
        let isFrameTransitioning = false;
        function openImgModal(id, date, imgUrl) {
            currentFrameIndex = allFrames.findIndex(f => f.id === id);
            showFrame(id, date, imgUrl);
        }
        function showFrame(id, date, imgUrl) {
            currentImgFrameId = id;
            var idx = allFrames.findIndex(f => f.id === id);
            if (idx !== -1) currentFrameIndex = idx;
            document.getElementById('imgModalTitle').textContent = `Captured Frame — #${frameNumber(id)} | ${date}`;
            var img = document.getElementById('imgModalSrc');
            var icon = document.getElementById('imgModalIcon');
            if (imgUrl) {
                // smooth fade + preload to avoid flicker
                img.style.opacity = '0';
                var pre = new Image();
                pre.onload = function() {
                    img.src = imgUrl;
                    img.style.display = 'block';
                    icon.style.display = 'none';
                    requestAnimationFrame(function(){ img.style.opacity = '1'; });
                    isFrameTransitioning = false;
                    preloadAdjacent();
                };
                pre.onerror = function() {
                    img.src = imgUrl;
                    img.style.display = 'block';
                    icon.style.display = 'none';
                    img.style.opacity = '1';
                    isFrameTransitioning = false;
                };
                pre.src = imgUrl;
                // fallback if already cached and onload doesn't fire quickly
                if (pre.complete) pre.onload();
            } else {
                img.style.display = 'none';
                icon.style.display = 'block';
                img.style.opacity = '1';
                isFrameTransitioning = false;
            }
            document.getElementById('imgModal').classList.add('active');
            updateArrows();
        }
        function preloadAdjacent() {
            [currentFrameIndex - 1, currentFrameIndex + 1].forEach(function(i){
                if (i >= 0 && i < allFrames.length && allFrames[i].url) {
                    var im = new Image(); im.src = allFrames[i].url;
                }
            });
        }
        function updateArrows() {
            var left = document.querySelector('.img-nav-left');
            var right = document.querySelector('.img-nav-right');
            if (left) {
                left.disabled = currentFrameIndex <= 0;
                left.style.opacity = currentFrameIndex <= 0 ? '0' : '1';
                left.style.pointerEvents = currentFrameIndex <= 0 ? 'none' : 'auto';
            }
            if (right) {
                right.disabled = currentFrameIndex >= allFrames.length - 1;
                right.style.opacity = currentFrameIndex >= allFrames.length - 1 ? '0' : '1';
                right.style.pointerEvents = currentFrameIndex >= allFrames.length - 1 ? 'none' : 'auto';
            }
        }
        function prevFrame() {
            if (isFrameTransitioning) return;
            if (currentFrameIndex > 0) {
                isFrameTransitioning = true;
                currentFrameIndex--;
                var f = allFrames[currentFrameIndex];
                showFrame(f.id, f.date, f.url);
            }
        }
        function nextFrame() {
            if (isFrameTransitioning) return;
            if (currentFrameIndex < allFrames.length - 1) {
                isFrameTransitioning = true;
                currentFrameIndex++;
                var f = allFrames[currentFrameIndex];
                showFrame(f.id, f.date, f.url);
            }
        }
        function closeImgModal() { document.getElementById('imgModal').classList.remove('active'); }

        document.getElementById('imgModal').addEventListener('click', function(e) {
            if (e.target === this) this.classList.remove('active');
        });
        document.addEventListener('keydown', function(e) {
            if (!document.getElementById('imgModal').classList.contains('active')) return;
            if (e.key === 'ArrowLeft') { e.preventDefault(); prevFrame(); }
            else if (e.key === 'ArrowRight') { e.preventDefault(); nextFrame(); }
            else if (e.key === 'Escape') closeImgModal();
        });

        // Swipe support for mobile / trackpad
        (function(){
            var startX = 0, startY = 0, threshold = 50;
            var wrap = document.querySelector('.img-modal-nav-wrapper');
            if (!wrap) return;
            wrap.addEventListener('touchstart', function(e){
                startX = e.touches[0].clientX; startY = e.touches[0].clientY;
            }, {passive:true});
            wrap.addEventListener('touchend', function(e){
                if (!document.getElementById('imgModal').classList.contains('active')) return;
                var dx = e.changedTouches[0].clientX - startX;
                var dy = e.changedTouches[0].clientY - startY;
                if (Math.abs(dx) > Math.abs(dy) && Math.abs(dx) > threshold) {
                    if (dx > 0) prevFrame(); else nextFrame();
                }
            }, {passive:true});
        })();

        // ---- Bulk selection ----
        function getSelectedIds() {
            return Array.from(document.querySelectorAll('.frame-checkbox:checked')).map(function(cb){ return cb.value; });
        }
        function updateBulkBar() {
            var ids = getSelectedIds();
            var unique = Array.from(new Set(ids));
            var count = unique.length;
            var allBoxes = document.querySelectorAll('.frame-checkbox');
            // sync select-all checkboxes (unique values — table + gallery duplicates)
            var selectAllTable = document.getElementById('selectAllTable');
            var totalUnique = new Set(Array.from(allBoxes).map(function(cb){return cb.value;})).size;
            var isAll = count === totalUnique && totalUnique > 0;
            if (selectAllTable) { selectAllTable.checked = isAll; selectAllTable.indeterminate = count > 0 && !isAll; }
            // highlight selected cards
            document.querySelectorAll('.frame-card').forEach(function(card){
                var cb = card.querySelector('.frame-checkbox');
                if (cb) card.classList.toggle('is-selected', cb.checked);
            });
            document.querySelectorAll('.frame-mobile-table tbody tr').forEach(function(tr){
                var cb = tr.querySelector('.frame-checkbox');
                if (cb) tr.classList.toggle('is-selected', cb.checked);
            });
            syncHeadingChecks();
            refreshFloatBar();
        }
        // A day heading's check mark mirrors the photos under it: filled when
        // every one is picked, half-filled when only some are. It carries its
        // own class so it is never counted as a selected frame.
        function syncHeadingChecks() {
            document.querySelectorAll('.frame-day').forEach(function(section){
                var dayCb = section.querySelector('.frame-day-checkbox');
                if (!dayCb) return;
                var boxes = section.querySelectorAll('.frame-checkbox');
                var on = 0;
                boxes.forEach(function(cb){ if (cb.checked) on++; });
                dayCb.checked = boxes.length > 0 && on === boxes.length;
                dayCb.indeterminate = on > 0 && on < boxes.length;
            });
        }
        function setAllCheckboxes(checked) {
            // set by unique id to keep table+gallery in sync
            var boxes = document.querySelectorAll('.frame-checkbox');
            boxes.forEach(function(cb){ cb.checked = checked; });
            updateBulkBar();
        }
        // ---- Floating action bar ----
        // The one selection toolbar on the page: it slides up from the bottom
        // edge whenever a photo is picked and hides again once nothing is
        // selected, so the delete action is within reach at any scroll depth.
        function refreshFloatBar() {
            var floatBar = document.getElementById('bulkFloat');
            if (!floatBar) return;
            var count = new Set(getSelectedIds()).size;
            document.getElementById('bulkFloatCount').textContent = count + ' selected';
            document.getElementById('bulkFloatNum').textContent = count;
            var btn = document.getElementById('bulkFloatDelete');
            if (btn) btn.disabled = count === 0;
            floatBar.classList.toggle('is-on', count > 0);
        }
        function clearSelection() {
            setAllCheckboxes(false);
        }
        document.addEventListener('change', function(e){
            // One tick on a day heading picks every photo under it. The photos
            // keep the existing per-frame sync with the phone table.
            if (e.target.classList.contains('frame-day-checkbox')) {
                var section = e.target.closest('.frame-day');
                if (section) {
                    section.querySelectorAll('.frame-checkbox').forEach(function(cb){ cb.checked = e.target.checked; });
                }
                updateBulkBar();
                return;
            }
            if (e.target.classList.contains('frame-checkbox') || e.target.id === 'selectAllTable') {
                if (e.target.id === 'selectAllTable') {
                    setAllCheckboxes(e.target.checked);
                } else {
                    // sync duplicate checkboxes for same frame id (gallery + table)
                    var val = e.target.value;
                    var checked = e.target.checked;
                    document.querySelectorAll('.frame-checkbox[value="' + val + '"]').forEach(function(cb){
                        cb.checked = checked;
                    });
                    updateBulkBar();
                }
            }
        });
        // initial state
        updateBulkBar();

        function openBulkDeleteModal() {
            var ids = getSelectedIds();
            var unique = Array.from(new Set(ids));
            if (unique.length === 0) return;
            document.getElementById('bulkDeleteMsg').textContent =
                'Are you sure you want to delete ' + unique.length + ' selected frame(s)? This action cannot be undone.';
            document.getElementById('bulkDeleteModal').classList.add('active');
        }
        function closeBulkDeleteModal() {
            document.getElementById('bulkDeleteModal').classList.remove('active');
        }
        function confirmBulkDelete() {
            var ids = Array.from(new Set(getSelectedIds()));
            if (ids.length === 0) return;
            var form = document.getElementById('bulkDeleteForm');
            // clear old inputs
            form.querySelectorAll('input[name="ids[]"]').forEach(function(el){ el.remove(); });
            ids.forEach(function(id){
                var inp = document.createElement('input');
                inp.type = 'hidden'; inp.name = 'ids[]'; inp.value = id;
                form.appendChild(inp);
            });
            form.submit();
        }
        document.getElementById('bulkDeleteModal').addEventListener('click', function(e) {
            if (e.target === this) closeBulkDeleteModal();
        });

        // ---- Auto-reload / Live update ----
        (function(){
            const pollUrl = "{{ route('admin.captured_frames.poll') }}";
            let currentTotal = {{ $frames->count() }};
            let livePendingFrames = null;
            let livePendingTotal = null;
            let liveUpdateTimer = null;
            let isPolling = false;

            function buildPollParams(){
                const p = new URLSearchParams();
                const s = document.querySelector('input[name="search"]');
                const d = document.querySelector('input[name="date"]');
                if (s && s.value) p.set('search', s.value);
                if (d && d.value) p.set('date', d.value);
                return p.toString();
            }

            function shouldPausePolling(){
                if (document.hidden) return true;
                if (document.getElementById('imgModal')?.classList.contains('active')) return true;
                if (document.getElementById('bulkDeleteModal')?.classList.contains('active')) return true;
                if (getSelectedIds().length > 0) return true;
                const active = document.activeElement;
                if (active && (active.tagName === 'INPUT' || active.tagName === 'TEXTAREA' || active.tagName === 'SELECT')) return true;
                return false;
            }

            function showLiveBanner(newCount){
                // auto-apply after 1s if not paused
                clearTimeout(liveUpdateTimer);
                liveUpdateTimer = setTimeout(function(){
                    if (shouldPausePolling()) return;
                    applyLiveUpdate();
                }, 1000);
            }

            window.dismissLiveBanner = function(){
                livePendingFrames = null;
                clearTimeout(liveUpdateTimer);
            };

            window.applyLiveUpdate = function(){
                clearTimeout(liveUpdateTimer);
                // Soft DOM update rather than a full reload: reloading would
                // throw whoever is scrolling hundreds of photos back to the top.
                if (livePendingFrames && livePendingFrames.length) {
                    // Take the payload before dismissing: dismissLiveBanner()
                    // nulls it, and reading it afterwards would throw, leaving
                    // allFrames stale so the poller saw the same "change" forever.
                    const incoming = livePendingFrames;
                    const incomingTotal = livePendingTotal;
                    dismissLiveBanner();
                    softUpdateFrames(incoming);
                    // also update allFrames for modal navigation
                    allFrames = incoming.map(f => ({id: f.id, date: f.date, url: f.url}));
                    // and the id => number lookup the card, modal and delete
                    // confirmation all read
                    framePositions = {};
                    incoming.forEach(function(f){ if (f.position != null) framePositions[f.id] = f.position; });
                    currentTotal = incomingTotal;
                } else {
                    window.location.reload();
                }
            };

            function esc(s){
                return String(s == null ? '' : s).replace(/[&<>"']/g, function(c){
                    return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
                });
            }

            // The warning for the mobile table. A phone is shown the table and
            // not the tiles, so this is the only place a warning can appear
            // there — and this poller rebuilds every row from scratch, which
            // means the mark has to be reproduced here as well, or a warning
            // raised after the page loaded would show on a desktop and stay
            // invisible on a phone.
            function warnMark(f){
                if (!f || !f.flagged) return '';
                return '<span class="frame-flag-inline" title="Warning raised by '
                    + esc(f.flagged_by || '') + ' on ' + esc(f.flagged_at || '')
                    + '" aria-label="Warning raised on this frame"><i class="fa-solid fa-triangle-exclamation"></i></span>';
            }

            function softUpdateFrames(frames){
                const tbody = document.querySelector('.frame-mobile-table tbody');
                const gallery = document.querySelector('.frame-gallery');
                // The server leaves out a frame whose picture is gone; rebuild
                // the same list so the numbering keeps matching what it rendered.
                frames = frames.filter(function(f){ return f.has_file; });
                if (tbody) {
                    tbody.innerHTML = '';
                    if (!frames.length) {
                        tbody.innerHTML = '<tr><td colspan="6" class="empty-cell">No frames found.</td></tr>';
                    } else {
                        frames.forEach(function(f){
                            const tr = document.createElement('tr');
                            // The row's tint follows the warning, for the same reason the
                            // mark does: a rebuilt row that forgot it would drop the
                            // warning off a phone while leaving it on a desktop.
                            if (f.flagged) tr.className = 'is-flagged';
                            tr.setAttribute('onclick', "openImgModal(" + f.id + ", '" + esc(f.date).replace(/'/g, "\\'") + "', '" + esc(f.url).replace(/'/g, "\\'") + "')");
                            tr.innerHTML = '<td class="col-check" onclick="event.stopPropagation()"><input type="checkbox" class="frame-checkbox" value="' + f.id + '" aria-label="Select frame ' + f.id + '"></td>' +
                                '<td><span class="frame-num">#' + f.position + '</span>' + warnMark(f) + '</td>' +
                                '<td>' + esc(f.date) + '</td>' +
                                '<td>' + esc(f.time) + '</td>' +
                                '<td>' + esc(f.camera) + '</td>' +
                                '<td><span class="view-photo-link"><i class="fa-solid fa-eye"></i> View Photo</span></td>';
                            tbody.appendChild(tr);
                        });
                    }
                }
                if (gallery) {
                    // Rebuild the same shape the server renders: one section
                    // per capture date. The grid itself needs no JavaScript.
                    gallery.innerHTML = '';
                    if (!frames.length) {
                        gallery.innerHTML = '<div class="empty-state">No frames found.</div>';
                    } else {
                        var byDay = {};
                        frames.forEach(function (f) {
                            var key = f.date_iso || 'unknown';
                            (byDay[key] = byDay[key] || []).push(f);
                        });
                        var lastMonth = null;
                        Object.keys(byDay).forEach(function (key) {
                            var photos = byDay[key];
                            // Same month heading the server prints: one per month,
                            // before its first day, so the rebuilt gallery is
                            // identical to the one loaded from the page.
                            if (key !== 'unknown') {
                                var monthLabel = new Date(key + 'T00:00:00').toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
                                if (monthLabel !== lastMonth) {
                                    lastMonth = monthLabel;
                                    var monthHead = document.createElement('h2');
                                    monthHead.className = 'frame-month';
                                    monthHead.textContent = monthLabel;
                                    gallery.appendChild(monthHead);
                                }
                            }
                            var section = document.createElement('section');
                            section.className = 'frame-day';
                            var head = document.createElement('h3');
                            head.className = 'frame-day-head';
                            var pretty = key === 'unknown'
                                ? 'Unknown date'
                                : new Date(key + 'T00:00:00').toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
                            head.innerHTML = '<label class="frame-head-check"><input type="checkbox" class="frame-day-checkbox" data-day="' + esc(key) + '" aria-label="Select every photo from ' + esc(pretty) + '"></label>' +
                                             '<span class="frame-day-date">' + esc(pretty) + '</span>' +
                                             '<span class="frame-day-count">' + photos.length + ' ' + (photos.length === 1 ? 'photo' : 'photos') + '</span>';
                            section.appendChild(head);

                            var grid = document.createElement('div');
                            grid.className = 'frame-day-grid';
                            photos.forEach(function (f) {
                                const card = document.createElement('div');
                                card.className = 'frame-card' + (f.flagged ? ' is-flagged' : '');
                                card.setAttribute('onclick', "openImgModal(" + f.id + ", '" + esc(f.date).replace(/'/g, "\\'") + "', '" + esc(f.url).replace(/'/g, "\\'") + "')");
                                card.innerHTML = '<label class="frame-checkbox-wrap" onclick="event.stopPropagation()"><input type="checkbox" class="frame-checkbox" value="' + f.id + '" aria-label="Select frame ' + f.id + '"></label>' +
                                    // The guard's warning, beside the picture.
                                    (f.flagged ? '<span class="frame-flag" title="Warning raised by ' + esc(f.flagged_by || 'Guard') + ' on ' + esc(f.flagged_at || '') + '" aria-label="Warning raised on this frame"><i class="fa-solid fa-triangle-exclamation"></i></span>' : '') +
                                    '<div class="frame-placeholder">' + (f.url ? '<img src="' + esc(f.url) + '" alt="Frame ' + f.position + '" loading="lazy">' : '') + '</div>' +
                                    '<div class="frame-meta"><span class="fid">Frame #' + f.position + '</span><span class="fdatetime">' + esc(f.time) + '</span></div>';
                                grid.appendChild(card);
                            });
                            section.appendChild(grid);
                            gallery.appendChild(section);
                        });
                    }
                }
                updateBulkBar();
            }

            async function poll(){
                if (isPolling || shouldPausePolling()) return;
                isPolling = true;
                try {
                    const qs = buildPollParams();
                    const url = pollUrl + (qs ? '?' + qs : '');
                    const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
                    if (!res.ok) throw new Error('poll failed');
                    const data = await res.json();
                    // The light payload carries ids only — enough to notice a change.
                    const serverIds = data.ids || [];
                    const localIds = allFrames.map(f=>f.id);
                    const hasNew = data.latest_id && localIds[0] !== data.latest_id;
                    const countChanged = typeof data.total === 'number' && data.total !== currentTotal;
                    // also catch a frame deleted elsewhere: it is in localIds but no longer in serverIds
                    const hasDiff = hasNew || countChanged || JSON.stringify(serverIds) !== JSON.stringify(localIds);
                    if (hasDiff && serverIds.length) {
                        // avoid spamming if already pending same data
                        if (JSON.stringify(serverIds) !== JSON.stringify((livePendingFrames||[]).map(f=>f.id))) {
                            // ids cannot rebuild the gallery, so ask once for the photo list
                            const fullRes = await fetch(url + (qs ? '&' : '?') + 'full=1', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
                            if (!fullRes.ok) throw new Error('poll full failed');
                            const fullData = await fullRes.json();
                            livePendingFrames = fullData.frames || [];
                            livePendingTotal = fullData.total;
                            showLiveBanner();
                        }
                    }
                } catch(e) {
                    // silent fail, keep polling
                } finally {
                    isPolling = false;
                }
            }

            // start polling every 3s, first check after 3s
            setInterval(poll, 3000);
            // also poll when tab becomes visible again
            document.addEventListener('visibilitychange', function(){ if (!document.hidden) poll(); });
        })();
    </script>

</body>
</html>
