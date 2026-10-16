{{--
    GUARD PAGE: The images captured by the camera — so the guard can see which vehicle passed through.
    Desktop layout mirrors the admin Captured Frames page (month/day grouped
    gallery, position-based frame numbers, "All dates" chip) but the guard
    panel has no delete feature.

    One thing is the guard's alone: the WARNING button on each photo. The
    guard is the one looking at these, so the guard is the one who can say
    which of them is worth a second look — the admin only ever sees the mark.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- Read by the warning button's fetch below. --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>LAGDA - Captured Frames</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    {{--
        Roboto is what Google Photos sets its date headings and captions in;
        it only styles this page's gallery, and the layout stands on the
        system fonts if the CDN is unreachable.
    --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap">
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css'])
    @vite(['resources/css/guard_responsive.css'])
</head>
<body>

    {{-- ===== MOBILE HEADER ===== --}}
    <div class="header guard-mobile-header">
        <div class="header-left">
            <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU"></div>
            <div class="header-text">
                <h1>Batangas State University - JPLPC Malvar</h1>
                <div class="univ-tag">The National Engineering University</div>
                <p>Logging Automation for Gate-entry Data Acquisition System | Guard Panel</p>
            </div>
        </div>
        <div class="header-right">
            <form method="POST" action="{{ route('guard.logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>

    <div class="header">
        <div class="header-left">
            <div class="logo">
                <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
            </div>
            <div class="header-text">
                <h1>Batangas State University - JPLPC Malvar</h1>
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
            <div class="records-panel frames-page">

                <div class="page-title-row">
                    <h2 class="page-title">Captured Frames</h2>
                </div>

                <form method="GET" action="{{ route('guard.frames') }}" class="filters-row">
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
                                    <a href="{{ route('guard.frames') }}" class="filter-reset" title="Show all dates"><i class="fa-solid fa-xmark"></i> All dates</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </form>

                @if(session('success'))
                    <div class="alert-success">{{ session('success') }}</div>
                @endif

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
                                    <th class="row-num">#</th>
                                    <th>Frame</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Camera</th>
                                    <th>Photo</th>
                                </tr>
                            </thead>
                            <tbody>
                                {{-- Counted by hand rather than with $loop, because a
                                     frame whose photo is gone renders no row at all and
                                     $loop would leave the gaps (1, 2, 4) in the numbering. --}}
                                @php $rowNo = 0; @endphp
                                @forelse($frames as $frame)
                                @if($frameExists[$frame->id] ?? false)
                                @php $rowNo++; @endphp
                                <tr data-frame-id="{{ $frame->id }}" onclick="openImgModal({{ $frame->id }}, '{{ $frame->captured_date?->format('F d, Y') ?? '—' }}', '{{ asset('storage/' . $frame->image_path) }}')">
                                    <td class="row-num">{{ $rowNo }}</td>
                                    <td>
                                        <span class="frame-num">#{{ $framePositions[$frame->id] ?? '' }}</span>
                                        {{-- The same warning the tile carries, repeated here
                                             because a phone is shown this table and no tiles.
                                             Without it the warning a guard raised would be
                                             invisible on the device most likely to be holding
                                             it. Read-only: it reports a warning, it does not
                                             raise or clear one. --}}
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

                    {{--
                        Desktop gallery, Google Photos style: the photos are
                        grouped under the day they were captured, and every tile
                        is the same size — the grid is pure CSS, so the page
                        needs no script to lay itself out. The markup is
                        server-rendered so it is complete without JavaScript.
                        View-only here: no checkmarks, no delete — the guard
                        panel never removes frames.
                    --}}
                    <div class="frame-gallery">
                        @php $frameMonth = null; @endphp
                        @forelse($frameCards as $dayIso => $dayCards)
                            @if($dayIso !== 'unknown')
                                @php $monthLabel = \Carbon\Carbon::parse($dayIso)->format('F Y'); @endphp
                                @if($monthLabel !== $frameMonth)
                                    @php $frameMonth = $monthLabel; $monthSlug = substr($dayIso, 0, 7); @endphp
                                    <h2 class="frame-month" id="month-{{ $monthSlug }}">{{ $monthLabel }}</h2>
                                @endif
                            @endif
                            <section class="frame-day">
                                <h3 class="frame-day-head">
                                    <span class="frame-day-date">{{ $dayIso === 'unknown' ? 'Unknown date' : \Carbon\Carbon::parse($dayIso)->format('l, F j, Y') }}</span>
                                    <span class="frame-day-count">{{ $dayCards->count() }} {{ \Illuminate\Support\Str::plural('photo', $dayCards->count()) }}</span>
                                </h3>
                                <div class="frame-day-grid">
                                    @foreach($dayCards as $card)
                                        @if($card['has_file'])
                                        <div class="frame-card"
                                             data-frame-id="{{ $card['frame']->id }}"
                                             onclick="openImgModal({{ $card['frame']->id }}, '{{ $card['frame']->captured_date?->format('F d, Y') ?? '—' }}', '{{ asset('storage/' . $card['frame']->image_path) }}')">
                                            {{-- THE WARNING MARK, once one has been
                                                 raised. The tile itself carries no
                                                 button — the guard raises a warning
                                                 from the full-size view, and this
                                                 only reports that one exists. --}}
                                            @if($card['frame']->isFlagged())
                                            <span class="frame-flag"
                                                  title="Warning raised by {{ e($card['frame']->flagged_by) }} on {{ $card['frame']->flagged_at->format('F d, Y h:i:s A') }}"
                                                  aria-label="This frame has a warning">
                                                <i class="fa-solid fa-triangle-exclamation"></i>
                                            </span>
                                            @endif
                                            <div class="frame-placeholder">
                                                <img src="{{ asset('storage/' . $card['frame']->image_path) }}" alt="Frame {{ $framePositions[$card['frame']->id] ?? '' }}" loading="lazy">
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

    {{-- ===== BOTTOM NAV ===== --}}
    <nav class="guard-nav">
        <a href="{{ route('guard.records') }}"><i class="fa-solid fa-folder"></i><span>Manage Records</span></a>
        <a href="{{ route('guard.scan_qr') }}"><i class="fa-solid fa-qrcode"></i><span>Scan QR Code</span></a>
        <a href="{{ route('guard.frames') }}" class="active"><i class="fa-solid fa-eye"></i><span>Captured Frames</span></a>
        <a href="{{ route('guard.password') }}"><i class="fa-solid fa-key"></i><span>Account</span></a>
    </nav>

    <div class="modal-overlay" id="imgModal">
        <div class="img-modal-box">
            {{-- Closing is a glance and a tap, so the control is an X in the
                 corner of the popup rather than a labelled button parked
                 underneath the photo — the corner is where a thumb already
                 goes for it. --}}
            <button type="button" class="img-modal-close" onclick="closeImgModal()" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <h3 id="imgModalTitle">Captured Frame</h3>
            <div class="img-modal-nav-wrapper">
                <button type="button" class="img-nav-arrow img-nav-left" onclick="prevFrame()"><i class="fa-solid fa-chevron-left"></i></button>
                <div class="img-modal-placeholder">
                    <img id="imgModalSrc" src="" alt="Captured Frame" style="max-width:100%;max-height:70vh;display:none;">
                    <i class="fa-solid fa-camera" id="imgModalIcon"></i>
                    {{-- THE GUARD'S WARNING BUTTON.
                         It lives here rather than on the tile: raising a
                         warning means having looked at the photo properly,
                         and a button on a small tile is far too easy to hit
                         by accident while scrolling. Its state is set by
                         showFrame(), which knows which photo is open. --}}
                    <button type="button" id="modalFlagBtn" class="frame-flag-btn" onclick="toggleFrameFlag(currentImgFrameId, this)">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span id="modalFlagLabel">Raise warning</span>
                    </button>
                </div>
                <button type="button" class="img-nav-arrow img-nav-right" onclick="nextFrame()"><i class="fa-solid fa-chevron-right"></i></button>
            </div>
        </div>
    </div>

    @php
        // The flag travels with the rest, so the full-size view can show the
        // button's state the moment it opens rather than after a round trip.
        $framesDataGuard = $frames->map(fn($f) => [
            'id' => $f->id,
            'date' => $f->captured_date?->format('F d, Y') ?? '—',
            'url' => asset('storage/' . $f->image_path),
            'flagged' => $f->isFlagged(),
            'flagged_by' => $f->flagged_by,
            'flagged_at' => $f->flagged_at?->format('F d, Y h:i:s A'),
        ])->values();
    @endphp
    <script>
        // A refreshed page comes back to the default view: any date filter (and
        // the page number it created) is dropped from the URL, so reloading
        // the page always shows every date again. Normal navigation keeps the filter.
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

        let allFrames = @json($framesDataGuard);
        // id => the number shown under the photo. Comes from the server so the
        // modal quotes the same number the card shows.
        let framePositions = @json($framePositions);
        function frameNumber(id) {
            return framePositions[id] != null ? framePositions[id] : '';
        }
        let currentFrameIndex = -1;
        let guardTotal = {{ $frames->count() }};

        function updateDateTime() {
            const now = new Date();
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'numeric', day: 'numeric' };
            const dEl = document.getElementById('date');
            const tEl = document.getElementById('time');
            if (dEl) dEl.textContent = now.toLocaleDateString('en-US', dateOptions);
            if (tEl) tEl.textContent = now.toLocaleTimeString('en-US');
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
            // Which photo is open decides what the warning button says, so
            // it is worked out again here every time the view moves on.
            renderModalFlag();
            var img = document.getElementById('imgModalSrc');
            var icon = document.getElementById('imgModalIcon');
            if (imgUrl) {
                img.style.opacity = '0';
                var pre = new Image();
                pre.onload = function() {
                    img.src = imgUrl;
                    img.style.display = 'block';
                    icon.style.display = 'none';
                    requestAnimationFrame(function(){ img.style.opacity = '1'; });
                    isFrameTransitioning = false;
                };
                pre.onerror = function() {
                    img.src = imgUrl;
                    img.style.display = 'block';
                    icon.style.display = 'none';
                    img.style.opacity = '1';
                    isFrameTransitioning = false;
                };
                pre.src = imgUrl;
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
        function closeImgModal() {
            document.getElementById('imgModal').classList.remove('active');
            // Polling is paused while a photo is open, so anything that
            // changed while it was — including a warning the guard just
            // raised, or one another guard raised meanwhile — went unchecked.
            // The photo is closed now, so check at once instead of leaving the
            // list a few seconds out of date with what the guard just did.
            if (window.pollFramesNow) window.pollFramesNow();
        }

        document.getElementById('imgModal').addEventListener('click', function(e) {
            if (e.target === this) this.classList.remove('active');
        });
        document.addEventListener('keydown', function(e) {
            if (!document.getElementById('imgModal').classList.contains('active')) return;
            if (e.key === 'ArrowLeft') { e.preventDefault(); prevFrame(); }
            else if (e.key === 'ArrowRight') { e.preventDefault(); nextFrame(); }
            else if (e.key === 'Escape') closeImgModal();
        });
        (function(){
            var startX=0,startY=0,threshold=50;
            var wrap=document.querySelector('.img-modal-nav-wrapper');
            if(!wrap) return;
            wrap.addEventListener('touchstart', function(e){ startX=e.touches[0].clientX; startY=e.touches[0].clientY; }, {passive:true});
            wrap.addEventListener('touchend', function(e){
                if(!document.getElementById('imgModal').classList.contains('active')) return;
                var dx=e.changedTouches[0].clientX-startX, dy=e.changedTouches[0].clientY-startY;
                if(Math.abs(dx)>Math.abs(dy) && Math.abs(dx)>threshold){ if(dx>0) prevFrame(); else nextFrame(); }
            }, {passive:true});
        })();

        // ---- Auto-reload / Live update for Guard ----
        (function(){
            const pollUrl = "{{ route('guard.frames.poll') }}";
            // The warning endpoint takes the frame id in the path, so this is
            // that URL carrying a placeholder the handler swaps out per tap.
            // Lives here because toggleFrameFlag() below does, and a missing
            // one is a ReferenceError the moment a guard taps the button.
            const flagUrl = @json(route('guard.frames.flag', '__FRAME__'));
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
            function shouldPause(){
                if (document.hidden) return true;
                if (document.getElementById('imgModal')?.classList.contains('active')) return true;
                const a=document.activeElement;
                if(a && (a.tagName==='INPUT'||a.tagName==='TEXTAREA'||a.tagName==='SELECT')) return true;
                return false;
            }
            function showBanner(newCount){
                clearTimeout(liveUpdateTimer);
                liveUpdateTimer=setTimeout(()=>{ if(!shouldPause()) applyLiveUpdateGuard(); },1000);
            }
            window.dismissLiveBannerGuard=function(){
                livePendingFrames=null;
                clearTimeout(liveUpdateTimer);
            };
            function esc(s){
                return String(s==null?'':s).replace(/[&<>"']/g,function(c){
                    return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
                });
            }

            // The warning for the mobile table. A phone is shown the table and
            // not the tiles, so this is the only place a warning can appear
            // there — and the poller rebuilds every row from scratch, so the
            // mark has to be reproduced here too or a warning raised after
            // the page loaded would show on a desktop and stay invisible on
            // the device most likely to be holding it.
            function warnMark(f){
                if (!f || !f.flagged) return '';
                return '<span class="frame-flag-inline" title="Warning raised by '
                    + esc(f.flagged_by || '') + ' on ' + esc(f.flagged_at || '')
                    + '" aria-label="Warning raised on this frame"><i class="fa-solid fa-triangle-exclamation"></i></span>';
            }

            // Draws the warning button as the photo currently open needs it:
            // red and reading "Remove warning" once one is on, pale and
            // reading "Raise warning" when it is not. The button lives in the
            // full-size view, so this runs again every time that view moves
            // to another photo.
            //
            // ON WINDOW: showFrame() lives outside this poller and calls it,
            // so a plain function declaration here would be invisible to it
            // and opening a photo would die with "not defined".
            window.renderModalFlag = function(){
                const btn = document.getElementById('modalFlagBtn');
                const label = document.getElementById('modalFlagLabel');
                if(!btn || !label) return;

                const f = allFrames.find(x => x.id === currentImgFrameId);
                const on = !!(f && f.flagged);

                btn.classList.toggle('is-on', on);
                btn.setAttribute('aria-pressed', on ? 'true' : 'false');
                btn.title = on
                    ? 'Warning raised by ' + (f.flagged_by || 'Guard') + '. Tap to take it back.'
                    : 'Raise a warning on this frame';
                label.textContent = on ? 'Remove warning' : 'Raise warning';
            }

            // Puts the mark on the photo's tile — and takes it away again.
            // Only a flagged photo carries one, so the grid reports which
            // frames have a warning without a button ever sitting on a
            // picture.
            function paintTileFlag(frameId, flagged, by, at){
                const title = 'Warning raised by ' + (by || 'Guard') + (at ? ' on ' + at : '');

                // The tile on the desktop gallery.
                const card = document.querySelector('.frame-card[data-frame-id="' + frameId + '"]');
                if(card){
                    const old = card.querySelector('.frame-flag');
                    if(old) old.remove();
                    if(flagged){
                        const span = document.createElement('span');
                        span.className = 'frame-flag';
                        span.setAttribute('aria-label', 'This frame has a warning');
                        span.title = title;
                        span.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i>';
                        // First child, so it is laid over the picture rather than
                        // trailing after the caption.
                        card.insertBefore(span, card.firstChild);
                    }
                }

                // And the row a phone is actually shown. Painting only the tile
                // meant that raising a warning on a phone changed something the
                // guard never sees: they tapped it, closed the photo, and the
                // list in front of them was unchanged — which reads as the tap
                // having done nothing at all.
                paintRowFlag(frameId, flagged, title);
            }

            function paintRowFlag(frameId, flagged, title){
                const row = document.querySelector('.frame-mobile-table tbody tr[data-frame-id="' + frameId + '"]');
                if(!row) return;

                const old = row.querySelector('.frame-flag-inline');
                if(old) old.remove();
                if(!flagged) return;

                const span = document.createElement('span');
                span.className = 'frame-flag-inline';
                span.setAttribute('aria-label', 'Warning raised on this frame');
                span.title = title;
                span.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i>';
                // Beside the frame number, which is where the server puts it.
                const num = row.querySelector('.frame-num');
                if(num) num.insertAdjacentElement('afterend', span);
                else row.querySelector('td').appendChild(span);
            }

            // THE GUARD'S WARNING BUTTON.
            //
            // The server owns the answer — this only mirrors it. Tapping
            // twice while a request is still in flight would send two
            // toggles and land back where it started, so the button is
            // disarmed until the response comes back.
            let flagBusy = false;
            window.toggleFrameFlag = async function(frameId, btn){
                if (flagBusy || !frameId) return;
                flagBusy = true;
                btn.disabled = true;
                btn.classList.add('is-busy');

                try{
                    const res = await fetch(flagUrl.replace('__FRAME__', frameId), {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        },
                        body: '{}'
                    });
                    if(!res.ok) throw new Error('flag');
                    const data = await res.json();

                    // Keep the page's own copy in step, so moving to another
                    // photo and back shows the right state without asking
                    // the server again.
                    const f = allFrames.find(x => x.id === frameId);
                    if(f){
                        f.flagged = !!data.flagged;
                        f.flagged_by = data.flagged_by;
                        f.flagged_at = data.flagged_at;
                    }

                    paintTileFlag(frameId, data.flagged, data.flagged_by, data.flagged_at);
                    renderModalFlag();
                } catch(e){
                    // Nothing changed on screen, so say so rather than leave
                    // the guard wondering whether it took.
                    alert('Could not save the warning. Please try again.');
                } finally {
                    flagBusy = false;
                    btn.disabled = false;
                    btn.classList.remove('is-busy');
                }
            };
            window.applyLiveUpdateGuard=function(){
                clearTimeout(liveUpdateTimer);
                if(livePendingFrames && livePendingFrames.length){
                    // The flag travels too, so the full-size view opens on
                    // the right button state for a photo that arrived after
                    // the page was loaded.
                    allFrames = livePendingFrames.map(f=>({id:f.id,date:f.date,url:f.url,flagged:f.flagged,flagged_by:f.flagged_by,flagged_at:f.flagged_at}));
                    guardTotal = livePendingTotal;
                    softUpdateFrames(livePendingFrames);
                    dismissLiveBannerGuard();
                } else window.location.reload();
            };
            // Rebuild the same shape the server renders: month headings, one
            // section per capture date, then the mobile table underneath.
            function softUpdateFrames(frames){
                const tbody = document.querySelector('.frame-mobile-table tbody');
                const gallery = document.querySelector('.frame-gallery');
                // The server leaves out a frame whose picture is gone; rebuild
                // the same list so the numbering keeps matching what it rendered.
                frames = frames.filter(function(f){ return f.has_file; });
                if(tbody){
                    tbody.innerHTML='';
                    if(!frames.length) tbody.innerHTML='<tr><td colspan="5" class="empty-cell">No frames found.</td></tr>';
                    else frames.forEach(function(f){
                        const tr=document.createElement('tr');
                        // The row's tint follows the warning, for the same reason the
                        // mark does: a rebuilt row that forgot it would drop the warning
                        // off a phone — the very device most likely to be holding it.
                        tr.setAttribute('data-frame-id', f.id);
                        tr.setAttribute('onclick',"openImgModal("+f.id+", '"+esc(f.date).replace(/'/g,"\\'")+"', '"+esc(f.url).replace(/'/g,"\\'")+"')");
                        tr.innerHTML='<td><span class="frame-num">#'+f.position+'</span>'+warnMark(f)+'</td>'+
                            '<td>'+esc(f.date)+'</td>'+
                            '<td>'+esc(f.time)+'</td>'+
                            '<td>'+esc(f.camera)+'</td>'+
                            '<td><span class="view-photo-link"><i class="fa-solid fa-eye"></i> View Photo</span></td>';
                        tbody.appendChild(tr);
                    });
                }
                if(gallery){
                    gallery.innerHTML='';
                    if(!frames.length) gallery.innerHTML='<div class="empty-state">No frames found.</div>';
                    else {
                        var byDay={};
                        frames.forEach(function(f){
                            var key=f.date_iso||'unknown';
                            (byDay[key]=byDay[key]||[]).push(f);
                        });
                        var lastMonth=null;
                        Object.keys(byDay).forEach(function(key){
                            var photos=byDay[key];
                            if(key!=='unknown'){
                                var monthLabel=new Date(key+'T00:00:00').toLocaleDateString('en-US',{month:'long',year:'numeric'});
                                if(monthLabel!==lastMonth){
                                    lastMonth=monthLabel;
                                    var monthHead=document.createElement('h2');
                                    monthHead.className='frame-month';
                                    monthHead.textContent=monthLabel;
                                    gallery.appendChild(monthHead);
                                }
                            }
                            var section=document.createElement('section');
                            section.className='frame-day';
                            var head=document.createElement('h3');
                            head.className='frame-day-head';
                            var pretty=key==='unknown'
                                ?'Unknown date'
                                :new Date(key+'T00:00:00').toLocaleDateString('en-US',{weekday:'long',year:'numeric',month:'long',day:'numeric'});
                            head.innerHTML='<span class="frame-day-date">'+esc(pretty)+'</span>'+
                                '<span class="frame-day-count">'+photos.length+' '+(photos.length===1?'photo':'photos')+'</span>';
                            section.appendChild(head);
                            var grid=document.createElement('div');
                            grid.className='frame-day-grid';
                            photos.forEach(function(f){
                                const card=document.createElement('div');
                                // Same tile the server rendered: the mark a
                                // warning leaves, and only when one exists.
                                // No button here — that lives in the
                                // full-size view.
                                card.className='frame-card';
                                card.setAttribute('data-frame-id', f.id);
                                card.setAttribute('onclick',"openImgModal("+f.id+", '"+esc(f.date).replace(/'/g,"\\'")+"', '"+esc(f.url).replace(/'/g,"\\'")+"')");
                                card.innerHTML=(f.flagged?'<span class="frame-flag" aria-label="This frame has a warning" title="Warning raised by '+esc(f.flagged_by||'Guard')+(f.flagged_at?' on '+esc(f.flagged_at):'')+'"><i class="fa-solid fa-triangle-exclamation"></i></span>':'')+
                                    '<div class="frame-placeholder">'+(f.url?'<img src="'+esc(f.url)+'" alt="Frame '+f.position+'" loading="lazy">':'')+'</div>'+
                                    '<div class="frame-meta"><span class="fid">Frame #'+f.position+'</span><span class="fdatetime">'+esc(f.time)+'</span></div>';
                                grid.appendChild(card);
                            });
                            section.appendChild(grid);
                            gallery.appendChild(section);
                        });
                    }
                }
            }
            async function poll(){
                if(isPolling || shouldPause()) return;
                isPolling=true;
                try{
                    const qs=buildPollParams();
                    const url=pollUrl+(qs?'?'+qs:'');
                    const res=await fetch(url,{headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},cache:'no-store'});
                    if(!res.ok) throw new Error('poll');
                    const data=await res.json();
                    const serverIds=(data.frames||[]).map(f=>f.id);
                    const localIds=allFrames.map(f=>f.id);
                    const hasNew=data.latest_id && localIds[0]!==data.latest_id;
                    const countChanged=typeof data.total==='number' && data.total!==guardTotal;
                    const hasDiff=hasNew||countChanged||JSON.stringify(serverIds)!==JSON.stringify(localIds.slice(0,serverIds.length));

                    // A warning changes none of the three things above: the
                    // frame count, the newest id and the list of ids all look
                    // exactly the same whether or not a warning was raised.
                    // So the comparison above is blind to it, and a warning
                    // raised here — or by another guard on another phone —
                    // would never reach this page. Compare the warnings
                    // themselves.
                    const serverFlags = {};
                    (data.frames||[]).forEach(function(f){ serverFlags[f.id] = f.flagged ? 1 : 0; });
                    let flagsChanged = false;
                    allFrames.forEach(function(f){
                        const want = serverFlags[f.id];
                        if (want !== undefined && want !== (f.flagged ? 1 : 0)) flagsChanged = true;
                    });

                    if (flagsChanged) {
                        // A warning is a correction to a photo already on
                        // screen, not new evidence to review, so it is applied
                        // straight away. It must not sit behind a banner
                        // waiting for a tap: the guard who raised it is
                        // looking at that photo right now.
                        livePendingFrames = data.frames;
                        livePendingTotal = data.total;
                        applyLiveUpdateGuard();
                    }
                    else if (hasDiff && serverIds.length) {
                        if(JSON.stringify(serverIds)!==JSON.stringify((livePendingFrames||[]).map(f=>f.id))){
                            livePendingFrames=data.frames;
                            livePendingTotal=data.total;
                            const newCount=Math.max(0,data.total-guardTotal);
                            showBanner(newCount>0?newCount:serverIds.length);
                        }
                    }
                }catch(e){}finally{isPolling=false;}
            }
            // Reachable from outside this closure so closing a photo can ask for
            // an immediate check. Put on window rather than declared here:
            // closeImgModal() is top-level, and a plain declaration in here
            // would be a name it cannot see — which is a ReferenceError at the
            // moment the guard taps the X, and nothing else.
            window.pollFramesNow = poll;
            setInterval(poll,3000);
            document.addEventListener('visibilitychange',function(){ if(!document.hidden) poll(); });
        })();
    </script>

</body>
</html>
