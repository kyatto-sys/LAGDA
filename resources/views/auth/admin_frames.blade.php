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
                <div class="user-name">Hello<br><strong>Admin!</strong></div>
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

                <h2 class="page-title">Captured Frames</h2>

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

                <div class="table-section">
                    {{-- Mobile-only table (matches guard panel mobile view) --}}
                    <div class="table-scroll">
                        <table class="data-table frame-mobile-table">
                            <thead>
                                <tr>
                                    <th>Frame</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Camera</th>
                                    <th>Photo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($frames ?? [] as $frame)
                                <tr onclick="openImgModal({{ $frame->id }}, '{{ $frame->captured_date?->format('F d, Y') ?? '—' }}', '{{ asset('storage/' . $frame->image_path) }}')">
                                    <td>#{{ $frame->id }}</td>
                                    <td>{{ $frame->captured_date?->format('F d, Y') ?? '—' }}</td>
                                    <td>{{ $frame->captured_time ? \Carbon\Carbon::parse($frame->captured_time)->format('h:i:s A') : '—' }}</td>
                                    <td>{{ $frame->camera_name ?? 'Gate Camera' }}</td>
                                    <td><span class="view-photo-link"><i class="fa-solid fa-eye"></i> View Photo</span></td>
                                </tr>
                                @empty
                                <tr><td colspan="5" class="empty-cell">No frames found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="frame-gallery">
                        @forelse($frames ?? [] as $frame)
                        <div class="frame-card" onclick="openImgModal({{ $frame->id }}, '{{ $frame->captured_date?->format('F d, Y') ?? '—' }}', '{{ asset('storage/' . $frame->image_path) }}')">
                            <div class="frame-placeholder">
                                @if($frame->image_path)
                                <img src="{{ asset('storage/' . $frame->image_path) }}" alt="Frame {{ $frame->id }}" style="position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover;">
                                @endif
                                <i class="fa-solid fa-camera" @if($frame->image_path) style="display:none" @endif></i>
                                <span class="cam-label">{{ $frame->camera_name ?? 'Gate Camera' }}</span>
                            </div>
                            <div class="frame-meta">
                                <span class="fid">Frame #{{ $frame->id }}</span>
                                <span class="fdatetime">{{ $frame->captured_date?->format('F d, Y') ?? '—' }} &middot; {{ $frame->captured_time ? \Carbon\Carbon::parse($frame->captured_time)->format('h:i:s A') : '—' }}</span>
                            </div>
                        </div>
                        @empty
                        <div class="empty-state">No frames found.</div>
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

    {{-- Hidden form used to submit the DELETE request after verification --}}
    <form id="deleteForm" method="POST" style="display:none;">
        @csrf
        @method('DELETE')
    </form>

    @php
        $framesData = $frames->map(fn($f) => ['id' => $f->id, 'date' => $f->captured_date?->format('F d, Y') ?? '—', 'url' => asset('storage/' . $f->image_path)])->values();
    @endphp
    <script>
        const allFrames = @json($framesData);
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
        function openImgModal(id, date, imgUrl) {
            currentFrameIndex = allFrames.findIndex(f => f.id === id);
            showFrame(id, date, imgUrl);
        }
        function showFrame(id, date, imgUrl) {
            currentImgFrameId = id;
            document.getElementById('imgModalTitle').textContent = `Captured Frame — ID ${id} | ${date}`;
            var img = document.getElementById('imgModalSrc');
            var icon = document.getElementById('imgModalIcon');
            if (imgUrl) {
                img.src = imgUrl;
                img.style.display = 'block';
                icon.style.display = 'none';
            } else {
                img.style.display = 'none';
                icon.style.display = 'block';
            }
            document.getElementById('imgModal').classList.add('active');
            updateArrows();
        }
        function updateArrows() {
            var left = document.querySelector('.img-nav-left');
            var right = document.querySelector('.img-nav-right');
            if (left) left.style.visibility = currentFrameIndex > 0 ? 'visible' : 'hidden';
            if (right) right.style.visibility = currentFrameIndex < allFrames.length - 1 ? 'visible' : 'hidden';
        }
        function prevFrame() {
            if (currentFrameIndex > 0) {
                var f = allFrames[currentFrameIndex - 1];
                showFrame(f.id, f.date, f.url);
            }
        }
        function nextFrame() {
            if (currentFrameIndex < allFrames.length - 1) {
                var f = allFrames[currentFrameIndex + 1];
                showFrame(f.id, f.date, f.url);
            }
        }
        function closeImgModal() { document.getElementById('imgModal').classList.remove('active'); }

        document.getElementById('imgModal').addEventListener('click', function(e) {
            if (e.target === this) this.classList.remove('active');
        });
        document.addEventListener('keydown', function(e) {
            if (!document.getElementById('imgModal').classList.contains('active')) return;
            if (e.key === 'ArrowLeft') prevFrame();
            else if (e.key === 'ArrowRight') nextFrame();
            else if (e.key === 'Escape') closeImgModal();
        });

        // ---- Delete verification flow ----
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
    </script>

</body>
</html>
