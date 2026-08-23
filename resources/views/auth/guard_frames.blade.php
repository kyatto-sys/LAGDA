{{--
    GUARD PAGE: The images captured by the camera — so the guard can see which vehicle passed through.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Captured Frames</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css'])
    @vite(['resources/css/guard_responsive.css'])
</head>
<body>

    {{-- ===== MOBILE HEADER ===== --}}
    <div class="header guard-mobile-header">
        <div class="header-left">
            <div class="logo"><img src="{{ asset('images/logo.png') }}" alt="BatStateU"></div>
            <div class="header-text">
                <h1>Batangas State University</h1>
                <div class="univ-tag">The National Engineering University</div>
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
                <h1>Batangas State University</h1>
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
            <div class="records-panel">

                <div class="page-title-row">
                    <h2 class="page-title">Captured Frames</h2>
                    <span class="live-badge" id="liveBadgeGuard" title="Auto-refresh is on"><span class="live-dot"></span> Live</span>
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

                <div class="live-banner" id="liveBannerGuard" style="display:none;">
                    <span class="live-banner-icon"><i class="fa-solid fa-rotate"></i></span>
                    <span id="liveBannerTextGuard">New frames detected</span>
                    <button type="button" class="btn-live-refresh" onclick="applyLiveUpdateGuard()">Refresh</button>
                    <button type="button" class="btn-live-dismiss" onclick="dismissLiveBannerGuard()" aria-label="Dismiss"><i class="fa-solid fa-xmark"></i></button>
                </div>

                <div class="table-section">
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

    {{-- ===== BOTTOM NAV ===== --}}
    <nav class="guard-nav">
        <a href="{{ route('guard.records') }}"><i class="fa-solid fa-folder"></i><span>Manage Records</span></a>
        <a href="{{ route('guard.scan_qr') }}"><i class="fa-solid fa-qrcode"></i><span>Scan QR Code</span></a>
        <a href="{{ route('guard.frames') }}" class="active"><i class="fa-solid fa-eye"></i><span>Captured Frames</span></a>
    </nav>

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
            <button class="btn-close-img" onclick="closeImgModal()">Close</button>
        </div>
    </div>

    @php
        $framesDataGuard = $frames->map(fn($f) => ['id' => $f->id, 'date' => $f->captured_date?->format('F d, Y') ?? '—', 'url' => asset('storage/' . $f->image_path)])->values();
    @endphp
    <script>
        let allFrames = @json($framesDataGuard);
        let currentFrameIndex = -1;
        let currentGuardPage = {{ $frames->currentPage() }};
        let guardTotal = {{ $frames->total() }};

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
            document.getElementById('imgModalTitle').textContent = `Captured Frame — ID ${id} | ${date}`;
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
            let livePendingFrames = null;
            let livePendingTotal = null;
            let liveUpdateTimer = null;
            let isPolling = false;
            const badge = document.getElementById('liveBadgeGuard');
            const banner = document.getElementById('liveBannerGuard');
            const bannerText = document.getElementById('liveBannerTextGuard');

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
                if(bannerText) bannerText.textContent = newCount + ' new frame(s) detected — updating…';
                if(banner) banner.style.display='flex';
                if(badge) badge.classList.add('has-update');
                clearTimeout(liveUpdateTimer);
                liveUpdateTimer=setTimeout(()=>{ if(!shouldPause()) applyLiveUpdateGuard(); },2500);
            }
            window.dismissLiveBannerGuard=function(){
                if(banner) banner.style.display='none';
                if(badge) badge.classList.remove('has-update');
                livePendingFrames=null;
                clearTimeout(liveUpdateTimer);
            };
            function esc(s){
                return String(s==null?'':s).replace(/[&<>"']/g,function(c){
                    return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
                });
            }
            window.applyLiveUpdateGuard=function(){
                clearTimeout(liveUpdateTimer);
                if(currentGuardPage===1 && livePendingFrames && livePendingFrames.length){
                    allFrames = livePendingFrames.map(f=>({id:f.id,date:f.date,url:f.url}));
                    guardTotal = livePendingTotal;
                    const tbody=document.querySelector('.frame-mobile-table tbody');
                    const gallery=document.querySelector('.frame-gallery');
                    const showing=document.querySelector('.showing-text');
                    if(showing && typeof livePendingTotal==='number'){
                        const shown=Math.min(livePendingFrames.length,10);
                        showing.textContent='Showing 1–'+shown+' of '+livePendingTotal+' results';
                    }
                    if(tbody){
                        tbody.innerHTML='';
                        if(!livePendingFrames.length) tbody.innerHTML='<tr><td colspan="5" class="empty-cell">No frames found.</td></tr>';
                        else livePendingFrames.forEach(function(f){
                            const tr=document.createElement('tr');
                            tr.setAttribute('onclick',"openImgModal("+f.id+", '"+esc(f.date).replace(/'/g,"\\'")+"', '"+esc(f.url).replace(/'/g,"\\'")+"')");
                            tr.innerHTML='<td>#'+f.id+'</td><td>'+esc(f.date)+'</td><td>'+esc(f.time)+'</td><td>'+esc(f.camera)+'</td><td><span class="view-photo-link"><i class="fa-solid fa-eye"></i> View Photo</span></td>';
                            tbody.appendChild(tr);
                        });
                    }
                    if(gallery){
                        gallery.innerHTML='';
                        if(!livePendingFrames.length) gallery.innerHTML='<div class="empty-state">No frames found.</div>';
                        else livePendingFrames.forEach(function(f){
                            const card=document.createElement('div');
                            card.className='frame-card';
                            card.setAttribute('onclick',"openImgModal("+f.id+", '"+esc(f.date).replace(/'/g,"\\'")+"', '"+esc(f.url).replace(/'/g,"\\'")+"')");
                            card.innerHTML='<div class="frame-placeholder">'+(f.url?'<img src="'+esc(f.url)+'" alt="Frame '+f.id+'" style="position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover;">':'')+'<i class="fa-solid fa-camera"'+(f.url?' style="display:none"':'')+'></i><span class="cam-label">'+esc(f.camera)+'</span></div><div class="frame-meta"><span class="fid">Frame #'+f.id+'</span><span class="fdatetime">'+esc(f.date)+' &middot; '+esc(f.time)+'</span></div>';
                            gallery.appendChild(card);
                        });
                    }
                    dismissLiveBannerGuard();
                    if(badge){ badge.classList.add('just-updated'); setTimeout(()=>badge.classList.remove('just-updated'),1200); }
                } else window.location.reload();
            };
            async function poll(){
                if(isPolling || shouldPause()) return;
                isPolling=true;
                if(badge) badge.classList.add('polling');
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
                    if(hasDiff && serverIds.length){
                        if(JSON.stringify(serverIds)!==JSON.stringify((livePendingFrames||[]).map(f=>f.id))){
                            livePendingFrames=data.frames;
                            livePendingTotal=data.total;
                            const newCount=Math.max(0,data.total-guardTotal);
                            showBanner(newCount>0?newCount:serverIds.length);
                        }
                    }
                }catch(e){}finally{isPolling=false; if(badge) badge.classList.remove('polling');}
            }
            setInterval(poll,8000);
            document.addEventListener('visibilitychange',function(){ if(!document.hidden) poll(); });
        })();
    </script>

</body>
</html>
