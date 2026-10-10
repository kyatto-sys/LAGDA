{{--
    ADMIN PAGE: Images captured by the LAGDA-YOLO camera (captured frames) — with search by camera name and filter by date.
    Layout mirrors the Guard panel: a data table on desktop and a card gallery on mobile,
    with a Delete button + verification popup on every frame.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Captured Frames</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css'])
</head>
<body>

    <div class="header">
        <div class="header-left">
            <div class="logo">
                <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
            </div>
            <div class="header-text">
                <h1>Batangas State University</h1>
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
            <div class="records-panel">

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
                            <div class="select-wrapper">
                                <i class="fa-solid fa-calendar-days"></i>
                                <input type="date" name="date" value="{{ request('date') }}" onchange="this.form.submit()">
                            </div>
                        </div>
                    </div>
                </form>

                @if(session('success'))
                    <div class="alert-success">{{ session('success') }}</div>
                @endif

                {{-- Bulk actions bar --}}
                <div class="bulk-bar" id="bulkBar" style="display:none;">
                    <div class="bulk-left">
                        <label class="bulk-select-all">
                            <input type="checkbox" id="selectAll">
                            <span>Select all on this page</span>
                        </label>
                        <span class="bulk-divider" aria-hidden="true"></span>
                        <span class="bulk-count" id="selectedCount">0 selected</span>
                    </div>
                    <button type="button" class="btn-danger bulk-delete-btn" id="bulkDeleteBtn" onclick="openBulkDeleteModal()" disabled>
                        <i class="fa-solid fa-trash-can"></i> Delete Selected (<span id="bulkCount">0</span>)
                    </button>
                </div>

                <div class="table-section">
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
                                <tr onclick="openImgModal({{ $frame->id }}, '{{ $frame->captured_date?->format('F d, Y') ?? '—' }}', '{{ asset('storage/' . $frame->image_path) }}')">
                                    <td class="col-check" onclick="event.stopPropagation()"><input type="checkbox" class="frame-checkbox" value="{{ $frame->id }}" aria-label="Select frame {{ $frame->id }}"></td>
                                    <td>#{{ $frame->id }}</td>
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
                         grouped under the day they were captured and JS packs
                         each group into justified rows that fill the width.
                         server-rendered (rather than built in JS) so the page
                         is complete without JavaScript, and the aspect ratio
                         on every card lets the rows size themselves before a
                         single image has loaded. --}}
                    <div class="frame-gallery">
                        @forelse($frameCards as $dayIso => $dayCards)
                            <section class="frame-day">
                                <h3 class="frame-day-head">
                                    <span class="frame-day-date">{{ $dayIso === 'unknown' ? 'Unknown date' : \Carbon\Carbon::parse($dayIso)->format('l, F j, Y') }}</span>
                                    <span class="frame-day-count">{{ $dayCards->count() }} {{ \Illuminate\Support\Str::plural('photo', $dayCards->count()) }}</span>
                                </h3>
                                <div class="frame-day-grid">
                                    @foreach($dayCards as $card)
                                        @if($card['has_file'])
                                        <div class="frame-card" data-aspect="{{ $card['aspect'] }}" onclick="openImgModal({{ $card['frame']->id }}, '{{ $card['frame']->captured_date?->format('F d, Y') ?? '—' }}', '{{ asset('storage/' . $card['frame']->image_path) }}')">
                                            <label class="frame-checkbox-wrap" onclick="event.stopPropagation()">
                                                <input type="checkbox" class="frame-checkbox" value="{{ $card['frame']->id }}" aria-label="Select frame {{ $card['frame']->id }}">
                                            </label>
                                            <div class="frame-placeholder">
                                                <img src="{{ asset('storage/' . $card['frame']->image_path) }}" alt="Frame {{ $card['frame']->id }}" loading="lazy">
                                            </div>
                                            <div class="frame-meta">
                                                <span class="fid">Frame #{{ $card['frame']->id }}</span>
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

                    <div class="pagination-row">
                        <span class="showing-text">Showing {{ $frames->firstItem() ?? 0 }}–{{ $frames->lastItem() ?? 0 }} of {{ $frames->total() ?? 0 }} results</span>
                        <div class="pagination">
                            @if ($frames->onFirstPage())
                                <span class="page-btn disabled"><i class="fa-solid fa-chevron-left"></i></span>
                            @else
                                <a href="{{ $frames->previousPageUrl() }}" class="page-btn"><i class="fa-solid fa-chevron-left"></i></a>
                            @endif

                            <span class="page-num active">{{ $frames->currentPage() }}</span>

                            @if ($frames->hasMorePages())
                                <a href="{{ $frames->nextPageUrl() }}" class="page-btn"><i class="fa-solid fa-chevron-right"></i></a>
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

    <div class="modal-overlay" id="imgModal">
        <div class="img-modal-box">
            <h3 id="imgModalTitle">Captured Frame</h3>
            <div class="img-modal-nav-wrapper">
                <button type="button" class="img-nav-arrow img-nav-left" onclick="prevFrame()"><i class="fa-solid fa-chevron-left"></i></button>
                <div class="img-modal-placeholder">
                    <img id="imgModalSrc" src="" alt="Captured Frame" style="max-width:100%;max-height:70vh;display:none;">
                    <i class="fa-solid fa-camera" id="imgModalIcon"></i>
                </div>
                <button type="button" class="img-nav-arrow img-nav-right" onclick="nextFrame()"><i class="fa-solid fa-chevron-right"></i></button>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-danger" onclick="openDeleteModal(currentImgFrameId)">Delete</button>
                <button class="btn-close-img" onclick="closeImgModal()">Close</button>
            </div>
        </div>
    </div>

    {{-- Verification popup shown before deleting a captured frame --}}
    <div class="modal-overlay" id="deleteModal">
        <div class="img-modal-box">
            <h3>Delete Captured Frame</h3>
            <p id="deleteMsg" class="delete-confirm-text">Are you sure you want to delete this frame? This action cannot be undone.</p>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeDeleteModal()">Cancel</button>
                <button type="button" class="btn-danger" onclick="confirmDelete()">Delete</button>
            </div>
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

    {{-- Hidden form used to submit the DELETE request after verification --}}
    <form id="deleteForm" method="POST" style="display:none;">
        @csrf
        @method('DELETE')
    </form>
    {{-- Hidden form for bulk delete --}}
    <form id="bulkDeleteForm" method="POST" action="{{ route('admin.captured_frames.bulk_destroy') }}" style="display:none;">
        @csrf
        @method('DELETE')
    </form>

    @php
        $framesData = $frames->map(fn($f) => ['id' => $f->id, 'date' => $f->captured_date?->format('F d, Y') ?? '—', 'url' => asset('storage/' . $f->image_path)])->values();
    @endphp
    <script>
        let allFrames = @json($framesData);
        let currentFrameIndex = -1;
        let currentAdminPage = {{ $frames->currentPage() }};
        let adminTotal = {{ $frames->total() }};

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
            document.getElementById('imgModalTitle').textContent = `Captured Frame — ID ${id} | ${date}`;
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
            var bar = document.getElementById('bulkBar');
            var countEl = document.getElementById('selectedCount');
            var bulkCountEl = document.getElementById('bulkCount');
            var btn = document.getElementById('bulkDeleteBtn');
            var allBoxes = document.querySelectorAll('.frame-checkbox');
            // show bar only if there is at least one frame on page
            if (allBoxes.length > 0) bar.style.display = 'flex';
            else bar.style.display = 'none';
            if (countEl) countEl.textContent = count + ' selected';
            if (bulkCountEl) bulkCountEl.textContent = count;
            if (btn) btn.disabled = count === 0;
            // sync select-all checkboxes (unique values — table + gallery duplicates)
            var selectAll = document.getElementById('selectAll');
            var selectAllTable = document.getElementById('selectAllTable');
            var totalUnique = new Set(Array.from(allBoxes).map(function(cb){return cb.value;})).size;
            var isAll = count === totalUnique && totalUnique > 0;
            if (selectAll) { selectAll.checked = isAll; selectAll.indeterminate = count > 0 && !isAll; }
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
        }
        function setAllCheckboxes(checked) {
            // set by unique id to keep table+gallery in sync
            var boxes = document.querySelectorAll('.frame-checkbox');
            boxes.forEach(function(cb){ cb.checked = checked; });
            updateBulkBar();
        }
        document.addEventListener('change', function(e){
            if (e.target.classList.contains('frame-checkbox') || e.target.id === 'selectAll' || e.target.id === 'selectAllTable') {
                if (e.target.id === 'selectAll' || e.target.id === 'selectAllTable') {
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

        // ---- Delete verification flow (single) ----
        let deleteId = null;
        function openDeleteModal(id) {
            deleteId = id;
            document.getElementById('deleteMsg').textContent =
                'Are you sure you want to delete Frame #' + id + '? This action cannot be undone.';
            document.getElementById('deleteModal').classList.add('active');
        }
        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
            deleteId = null;
        }
        function confirmDelete() {
            const form = document.getElementById('deleteForm');
            form.action = '{{ url('/admin/frames') }}/' + deleteId;
            form.submit();
        }
        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) closeDeleteModal();
        });

        // ---- Google Photos style justified rows (desktop gallery) ---------
        // The cards arrive grouped by date and in no particular row order, so
        // JS re-wraps them: keep adding photos until the row would overflow
        // the width at the target height, then scale that row back until it
        // fits exactly. Same idea as Google Photos: rows always span the full
        // width, and each row's height depends on the photos it ended up with.
        const FRAME_ROW_TARGET = 180;   // px the row aims for while packing
        const FRAME_ROW_GAP = 6;
        const FRAME_ROW_MIN = 110;
        const FRAME_ROW_MAX = 260;

        function frameAspect(card) {
            var known = parseFloat(card.dataset.aspect);
            if (known > 0) return known;
            var img = card.querySelector('img');
            if (img && img.naturalWidth && img.naturalHeight) return img.naturalWidth / img.naturalHeight;
            return 4 / 3;   // the YOLO camera's shape
        }

        function layoutFrameGallery() {
            document.querySelectorAll('.frame-day-grid').forEach(function (grid) {
                var cards = Array.prototype.slice.call(grid.querySelectorAll('.frame-card'));
                if (!cards.length) return;
                var width = grid.clientWidth;
                if (!width) return;

                grid.innerHTML = '';
                var row = [];
                var ratioSum = 0;

                function flushRow() {
                    if (!row.length) return;
                    var gaps = FRAME_ROW_GAP * (row.length - 1);
                    var natural = (width - gaps) / ratioSum;
                    var height = Math.round(Math.max(FRAME_ROW_MIN, Math.min(FRAME_ROW_MAX, natural)));

                    // A row whose photos would need to be taller than the cap
                    // stops reaching the panel edge, and Google Photos answers
                    // that by cropping rather than leaving a hole: hand the
                    // leftover width to the photos in proportion to their own
                    // width. A lone photo is left at its own shape instead —
                    // stretching one photo across the whole panel looks broken.
                    var stretch = natural > FRAME_ROW_MAX && row.length > 1;

                    var rowEl = document.createElement('div');
                    rowEl.className = 'frame-row';
                    rowEl.style.height = height + 'px';
                    row.forEach(function (card) {
                        var aspect = frameAspect(card);
                        card.style.width = Math.round(stretch
                            ? (width - gaps) * (aspect / ratioSum)
                            : aspect * height) + 'px';
                        card.style.height = height + 'px';
                        rowEl.appendChild(card);
                    });
                    grid.appendChild(rowEl);
                    row = [];
                    ratioSum = 0;
                }

                cards.forEach(function (card) {
                    row.push(card);
                    ratioSum += frameAspect(card);
                    var packed = ratioSum * FRAME_ROW_TARGET + FRAME_ROW_GAP * (row.length - 1);
                    if (packed >= width) flushRow();
                });
                flushRow();
            });
        }

        // Cards built by the live-update path arrive without a server-measured
        // ratio, so measure them as their images load and re-pack the rows.
        function watchFrameImages(root) {
            (root || document).querySelectorAll('.frame-day-grid img').forEach(function (img) {
                if (img.dataset.ratioWatched) return;
                img.dataset.ratioWatched = '1';
                var measure = function () {
                    var card = img.closest('.frame-card');
                    if (card && !card.dataset.aspect && img.naturalWidth && img.naturalHeight) {
                        card.dataset.aspect = (img.naturalWidth / img.naturalHeight).toFixed(4);
                    }
                    layoutFrameGallery();
                };
                if (img.complete) measure();
                else img.addEventListener('load', measure);
            });
        }

        if (document.querySelector('.frame-gallery')) {
            layoutFrameGallery();
            watchFrameImages();
            // Web fonts and the sidebar settling can nudge the panel width.
            window.addEventListener('load', function () { layoutFrameGallery(); });
            var frameRelayoutTimer = null;
            window.addEventListener('resize', function () {
                clearTimeout(frameRelayoutTimer);
                frameRelayoutTimer = setTimeout(layoutFrameGallery, 150);
            });
        }

        // ---- Auto-reload / Live update ----
        (function(){
            const pollUrl = "{{ route('admin.captured_frames.poll') }}";
            const currentPage = {{ $frames->currentPage() }};
            let currentTotal = {{ $frames->total() }};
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
                if (document.getElementById('deleteModal')?.classList.contains('active')) return true;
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
                // if on first page and we have fresh frames, do soft DOM update instead of full reload
                if (currentPage === 1 && livePendingFrames && livePendingFrames.length) {
                    softUpdateFrames(livePendingFrames, livePendingTotal);
                    dismissLiveBanner();
                    // also update allFrames for modal navigation
                    allFrames = livePendingFrames.map(f => ({id: f.id, date: f.date, url: f.url}));
                    currentTotal = livePendingTotal;
                } else {
                    window.location.reload();
                }
            };

            function esc(s){
                return String(s == null ? '' : s).replace(/[&<>"']/g, function(c){
                    return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
                });
            }

            function softUpdateFrames(frames, total){
                const tbody = document.querySelector('.frame-mobile-table tbody');
                const gallery = document.querySelector('.frame-gallery');
                const showing = document.querySelector('.showing-text');
                if (showing && typeof total === 'number') {
                    showing.textContent = 'Showing 1–' + frames.length + ' of ' + total + ' results';
                }
                if (tbody) {
                    tbody.innerHTML = '';
                    if (!frames.length) {
                        tbody.innerHTML = '<tr><td colspan="6" class="empty-cell">No frames found.</td></tr>';
                    } else {
                        frames.forEach(function(f){
                            const tr = document.createElement('tr');
                            tr.setAttribute('onclick', "openImgModal(" + f.id + ", '" + esc(f.date).replace(/'/g, "\\'") + "', '" + esc(f.url).replace(/'/g, "\\'") + "')");
                            tr.innerHTML = '<td class="col-check" onclick="event.stopPropagation()"><input type="checkbox" class="frame-checkbox" value="' + f.id + '" aria-label="Select frame ' + f.id + '"></td>' +
                                '<td>#' + f.id + '</td>' +
                                '<td>' + esc(f.date) + '</td>' +
                                '<td>' + esc(f.time) + '</td>' +
                                '<td>' + esc(f.camera) + '</td>' +
                                '<td><span class="view-photo-link"><i class="fa-solid fa-eye"></i> View Photo</span></td>';
                            tbody.appendChild(tr);
                        });
                    }
                }
                if (gallery) {
                    // Rebuild the same shape the server renders: one section per
                    // capture date, then let the justified-row engine pack the
                    // photos inside each one.
                    gallery.innerHTML = '';
                    if (!frames.length) {
                        gallery.innerHTML = '<div class="empty-state">No frames found.</div>';
                    } else {
                        var byDay = {};
                        frames.forEach(function (f) {
                            var key = f.date_iso || 'unknown';
                            (byDay[key] = byDay[key] || []).push(f);
                        });
                        Object.keys(byDay).forEach(function (key) {
                            var photos = byDay[key];
                            var section = document.createElement('section');
                            section.className = 'frame-day';
                            var head = document.createElement('h3');
                            head.className = 'frame-day-head';
                            var pretty = key === 'unknown'
                                ? 'Unknown date'
                                : new Date(key + 'T00:00:00').toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
                            head.innerHTML = '<span class="frame-day-date">' + esc(pretty) + '</span>' +
                                             '<span class="frame-day-count">' + photos.length + ' ' + (photos.length === 1 ? 'photo' : 'photos') + '</span>';
                            section.appendChild(head);

                            var grid = document.createElement('div');
                            grid.className = 'frame-day-grid';
                            photos.forEach(function (f) {
                                const card = document.createElement('div');
                                card.className = 'frame-card';
                                card.setAttribute('onclick', "openImgModal(" + f.id + ", '" + esc(f.date).replace(/'/g, "\\'") + "', '" + esc(f.url).replace(/'/g, "\\'") + "')");
                                card.innerHTML = '<label class="frame-checkbox-wrap" onclick="event.stopPropagation()"><input type="checkbox" class="frame-checkbox" value="' + f.id + '" aria-label="Select frame ' + f.id + '"></label>' +
                                    '<div class="frame-placeholder">' + (f.url ? '<img src="' + esc(f.url) + '" alt="Frame ' + f.id + '" loading="lazy">' : '') + '</div>' +
                                    '<div class="frame-meta"><span class="fid">Frame #' + f.id + '</span><span class="fdatetime">' + esc(f.time) + '</span></div>';
                                grid.appendChild(card);
                            });
                            section.appendChild(grid);
                            gallery.appendChild(section);
                        });
                        watchFrameImages(gallery);
                        layoutFrameGallery();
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
                    const serverIds = (data.frames || []).map(f=>f.id);
                    const localIds = allFrames.map(f=>f.id);
                    const hasNew = data.latest_id && localIds[0] !== data.latest_id;
                    const countChanged = typeof data.total === 'number' && data.total !== currentTotal;
                    // also detect deleted frames (local id not in server latest but was in previous)
                    const hasDiff = hasNew || countChanged || JSON.stringify(serverIds) !== JSON.stringify(localIds.slice(0, serverIds.length));
                    if (hasDiff && serverIds.length) {
                        // avoid spamming if already pending same data
                        if (JSON.stringify(serverIds) !== JSON.stringify((livePendingFrames||[]).map(f=>f.id))) {
                            livePendingFrames = data.frames;
                            livePendingTotal = data.total;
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
