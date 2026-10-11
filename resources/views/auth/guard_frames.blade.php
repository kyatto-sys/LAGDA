{{--
    GUARD PAGE: The images captured by the camera — so the guard can see which vehicle passed through.
    Desktop layout mirrors the admin Captured Frames page (month/day grouped
    gallery, position-based frame numbers, "All dates" chip) but the guard
    panel has no delete feature — it is view-only.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
                                    <th>Frame</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Camera</th>
                                    <th>Photo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($frames as $frame)
                                @if($frameExists[$frame->id] ?? false)
                                <tr onclick="openImgModal({{ $frame->id }}, '{{ $frame->captured_date?->format('F d, Y') ?? '—' }}', '{{ asset('storage/' . $frame->image_path) }}')">
                                    <td>#{{ $framePositions[$frame->id] ?? '' }}</td>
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
                        {{--
                            Month quick navigation: one pill per month, stuck
                            under the header while the timeline scrolls past.
                            Clicking a pill glides to that month; the pill for
                            the month currently in view fills in maroon.
                        --}}
                        @php
                            $frameMonths = [];
                            foreach ($frameCards as $dayIso => $dayCards) {
                                if ($dayIso === 'unknown') continue;
                                $ym = substr($dayIso, 0, 7);
                                if (!isset($frameMonths[$ym])) {
                                    $frameMonths[$ym] = \Carbon\Carbon::parse($ym . '-01')->format('F Y');
                                }
                            }
                        @endphp
                        @if(count($frameMonths) > 1)
                        <div class="frame-month-nav" id="frameMonthNav">
                            @foreach($frameMonths as $ym => $label)
                                <a href="#month-{{ $ym }}" class="frame-month-pill" data-month="{{ $ym }}">{{ $label }}</a>
                            @endforeach>
                        </div>
                        @endif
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
                                        <div class="frame-card" onclick="openImgModal({{ $card['frame']->id }}, '{{ $card['frame']->captured_date?->format('F d, Y') ?? '—' }}', '{{ asset('storage/' . $card['frame']->image_path) }}')">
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

        // ---- Month quick navigation ----
        (function(){
            var nav = document.getElementById('frameMonthNav');
            if (!nav) return;
            var pills = Array.prototype.slice.call(nav.querySelectorAll('.frame-month-pill'));
            if (!pills.length) return;

            // Clicking a pill glides to that month's heading.
            pills.forEach(function(pill){
                pill.addEventListener('click', function(e){
                    e.preventDefault();
                    var target = document.getElementById('month-' + pill.getAttribute('data-month'));
                    if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            });

            // Scroll-spy: the pill for the month currently in view fills in.
            var headings = [];
            pills.forEach(function(pill){
                var h = document.getElementById('month-' + pill.getAttribute('data-month'));
                if (h) headings.push({ ym: pill.getAttribute('data-month'), el: h });
            });
            if (!headings.length) return;

            var spyTicking = false;
            function updateSpy(){
                spyTicking = false;
                // The active month is the last heading above the threshold
                // line (sticky header 70px + nav bar + breathing room).
                var threshold = 150;
                var active = headings[0].ym;
                for (var i = 0; i < headings.length; i++) {
                    if (headings[i].el.getBoundingClientRect().top <= threshold) active = headings[i].ym;
                }
                pills.forEach(function(pill){
                    pill.classList.toggle('active', pill.getAttribute('data-month') === active);
                });
            }
            function onScroll(){
                if (!spyTicking) { spyTicking = true; requestAnimationFrame(updateSpy); }
            }
            window.addEventListener('scroll', onScroll, { passive: true });
            window.addEventListener('resize', onScroll);
            updateSpy();
        })();

        // ---- Auto-reload / Live update for Guard ----
        (function(){
            const pollUrl = "{{ route('guard.frames.poll') }}";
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
            window.applyLiveUpdateGuard=function(){
                clearTimeout(liveUpdateTimer);
                if(livePendingFrames && livePendingFrames.length){
                    allFrames = livePendingFrames.map(f=>({id:f.id,date:f.date,url:f.url}));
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
                        tr.setAttribute('onclick',"openImgModal("+f.id+", '"+esc(f.date).replace(/'/g,"\\'")+"', '"+esc(f.url).replace(/'/g,"\\'")+"')");
                        tr.innerHTML='<td>#'+f.position+'</td>'+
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
                                card.className='frame-card';
                                card.setAttribute('onclick',"openImgModal("+f.id+", '"+esc(f.date).replace(/'/g,"\\'")+"', '"+esc(f.url).replace(/'/g,"\\'")+"')");
                                card.innerHTML='<div class="frame-placeholder">'+(f.url?'<img src="'+esc(f.url)+'" alt="Frame '+f.position+'" loading="lazy">':'')+'</div>'+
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
                    if(hasDiff && serverIds.length){
                        if(JSON.stringify(serverIds)!==JSON.stringify((livePendingFrames||[]).map(f=>f.id))){
                            livePendingFrames=data.frames;
                            livePendingTotal=data.total;
                            const newCount=Math.max(0,data.total-guardTotal);
                            showBanner(newCount>0?newCount:serverIds.length);
                        }
                    }
                }catch(e){}finally{isPolling=false;}
            }
            setInterval(poll,3000);
            document.addEventListener('visibilitychange',function(){ if(!document.hidden) poll(); });
        })();
    </script>

</body>
</html>
