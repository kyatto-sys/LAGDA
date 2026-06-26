<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Captured Frames</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/admin_main.css', 'resources/css/header_sidebar.css'])
    <style>
        .page-title {
            font-size: 22px;
            font-weight: 700;
            color: #8B0000;
            margin-bottom: 18px;
        }

        .view-link {
            color: #1a56a0;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
        }
        .view-link:hover { text-decoration: underline; }

        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.3);
            z-index: 200;
            align-items: center;
            justify-content: center;
        }
        .modal-overlay.open { display: flex; }

        .modal-box {
            background: #fff;
            border-radius: 8px;
            padding: 22px 26px;
            box-shadow: 0 4px 24px rgba(0,0,0,.2);
            min-width: 240px;
        }
        .modal-box h3 {
            font-size: 14px;
            font-weight: 700;
            color: #8B0000;
            margin-bottom: 12px;
        }
        .modal-box input[type="date"] {
            width: 100%;
            padding: 7px 10px;
            border: 1.5px solid #ccc;
            border-radius: 5px;
            font-size: 13px;
            outline: none;
            margin-bottom: 12px;
            font-family: inherit;
        }
        .modal-box input[type="date"]:focus { border-color: #8B0000; }
        .modal-actions {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
        }
        .modal-actions button {
            padding: 6px 14px;
            border-radius: 5px;
            border: none;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
        }
        .btn-apply  { background: #8B0000; color: #fff; }
        .btn-apply:hover  { background: #6e0000; }
        .btn-cancel { background: #e0e0e0; color: #333; }
        .btn-cancel:hover { background: #bbb; }

        .img-modal-box {
            background: #fff;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 6px 32px rgba(0,0,0,.3);
            max-width: 90vw;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
        }
        .img-modal-box h3 {
            font-size: 14px;
            font-weight: 700;
            color: #8B0000;
            align-self: flex-start;
        }
        .img-placeholder {
            width: 480px;
            max-width: 80vw;
            height: 280px;
            background: #f5e8e8;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #8B0000;
            font-size: 52px;
        }
        .btn-close-img {
            background: #8B0000;
            color: #fff;
            border: none;
            border-radius: 5px;
            padding: 7px 22px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            align-self: flex-end;
            font-family: inherit;
        }
        .btn-close-img:hover { background: #6e0000; }

        .filters-row { margin-bottom: 20px; }
    </style>
</head>
<body>

    <div class="header">
        <div class="logo">
            <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
        </div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <p>Logging Automation for Gate-entry Acquisition System | Admin Panel</p>
        </div>
        <div class="header-right">
            <div class="datetime">
                <span id="date"></span><br>
                <span id="time"></span>
            </div>
            <div class="user-info">
                <div class="user-avatar"><i class="fa-solid fa-circle-user"></i></div>
                <div>Hello<br><strong>Admin!</strong></div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>

    <div class="layout">

        <div class="sidebar">
            <div class="sidebar-top">
                <div class="sidebar-group-label">Reports</div>
                <ul>
                    <li><a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-chart-simple"></i><span>Monthly Summary</span></a></li>
                </ul>
                <div class="sidebar-divider"></div>
                <div class="sidebar-group-label">Records</div>
                <ul>
                    <li><a href="{{ route('admin.manage_records') }}"><i class="fa-solid fa-address-card"></i><span>Manage Records</span></a></li>
                    <li><a href="{{ route('admin.flagged_entries') }}"><i class="fa-solid fa-flag"></i><span>Flagged Entries</span></a></li>
                    <li><a href="{{ route('admin.verify_document') }}"><i class="fa-solid fa-file-circle-check"></i><span>Verify Document</span></a></li>
                </ul>
                <div class="sidebar-divider"></div>
                <div class="sidebar-group-label">Accounts</div>
                <ul>
                    <li><a href="{{ route('admin.manage_accounts') }}"><i class="fa-solid fa-users"></i><span>Manage Account</span></a></li>
                </ul>
                <div class="sidebar-divider"></div>
                <div class="sidebar-group-label">System</div>
                <ul>
                    <li><a href="{{ route('admin.temp_qrcode') }}"><i class="fa-solid fa-qrcode"></i><span>Temporary QR Code</span></a></li>
                    <li class="active"><a href="{{ route('admin.captured_frames') }}"><i class="fa-solid fa-camera"></i><span>Captured Frames</span></a></li>
                </ul>
            </div>
            <div class="sidebar-bottom">
                <div class="sidebar-divider"></div>
                <ul>
                    <li><a href="{{ route('admin.update_password') }}"><i class="fa-solid fa-key"></i><span>Update Password</span></a></li>
                </ul>
            </div>
        </div>

        <div class="main-content">
            <div class="records-panel">

                <h2 class="page-title">Captured Frames</h2>

<<<<<<< HEAD
                <form method="GET" action="{{ route('admin.captured_frames') }}" class="filters-row" style="margin-bottom:20px;">
=======
                <form method="GET" action="{{ route('admin.captured_frames') }}" class="filters-row">
>>>>>>> 19a01840268b6b71551fcf7d33d457e8053ca8e1
                    <div class="filters-left">
                        <div class="search-wrapper">
                            <input type="text" name="search" placeholder="Search" value="{{ request('search') }}">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </div>
<<<<<<< HEAD
                        <button type="submit" class="btn-search">Search</button>
                    </div>
                    <div class="filters-right">
                        <div class="filter-group">
                            <label>Filter by Date:</label>
                            <div class="select-wrapper">
                                <i class="fa-solid fa-calendar-days"></i>
                                <input type="date" name="date" value="{{ request('date') }}" onchange="this.form.submit()">
                            </div>
=======
                        <div class="filter-wrap" style="display:flex;align-items:center;gap:8px;">
                            <button class="btn-search" type="button" onclick="openDateModal()">
                                <i class="fa-solid fa-calendar"></i> <span id="filterDateLabel">Select Date</span>
                            </button>
>>>>>>> 19a01840268b6b71551fcf7d33d457e8053ca8e1
                        </div>
                    </div>
                </form>

                <div class="table-section">
<<<<<<< HEAD
                    <div class="frame-gallery">
                        @forelse($frames ?? [] as $frame)
                        <div class="frame-card" onclick="openImgModal({{ $frame->id }}, '{{ $frame->captured_date?->format('F d, Y') ?? '—' }}')">
                            <div class="frame-placeholder">
                                <i class="fa-solid fa-camera"></i>
                                <span class="cam-label">{{ $frame->camera_name ?? 'Gate Camera' }}</span>
                            </div>
                            <div class="frame-meta">
                                <span class="fid">Frame #{{ $frame->id }}</span>
                                <span class="fdatetime">{{ $frame->captured_date?->format('F d, Y') ?? '—' }} &middot; {{ $frame->captured_time ?? '—' }}</span>
                            </div>
                        </div>
                        @empty
                        <div style="grid-column:1/-1;padding:40px;color:#888;text-align:center;">No frames found.</div>
                        @endforelse
                    </div>
=======
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Date</th>
                                <th>Timestamp</th>
                                <th>Image</th>
                            </tr>
                        </thead>
                        <tbody id="framesBody"></tbody>
                    </table>
>>>>>>> 19a01840268b6b71551fcf7d33d457e8053ca8e1

                    <div class="pagination-row">
                        <span class="showing-text">Showing {{ $frames->firstItem() ?? 0 }}–{{ $frames->lastItem() ?? 0 }} of {{ $frames->total() ?? 0 }} results</span>
                        <div class="pagination">
                            @if ($frames->onFirstPage())
                                <span class="page-btn disabled">&lt; Previous Page</span>
                            @else
                                <a href="{{ $frames->previousPageUrl() }}" class="page-btn">&lt; Previous Page</a>
                            @endif

                            @foreach ($frames->getUrlRange(1, $frames->lastPage()) as $page => $url)
                                @if ($page == $frames->currentPage())
                                    <span class="page-num active">{{ $page }}</span>
                                @else
                                    <a href="{{ $url }}" class="page-num">{{ $page }}</a>
                                @endif
                            @endforeach

                            @if ($frames->hasMorePages())
                                <a href="{{ $frames->nextPageUrl() }}" class="page-btn">Next Page &gt;</a>
                            @else
                                <span class="page-btn disabled">Next Page &gt;</span>
                            @endif
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div class="modal-overlay" id="dateModal">
        <div class="modal-box">
            <h3>Filter by Date</h3>
            <input type="date" id="dateInput">
            <div class="modal-actions">
                <button class="btn-cancel" onclick="closeDateModal()">Cancel</button>
                <button class="btn-apply" onclick="applyDateFilter()">Apply</button>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="imgModal">
        <div class="img-modal-box">
            <h3 id="imgModalTitle">Captured Frame</h3>
            <div class="img-placeholder">
                <i class="fa-solid fa-camera"></i>
            </div>
            <button class="btn-close-img" onclick="closeImgModal()">Close</button>
        </div>
    </div>

    <script>
        function updateDateTime() {
            const now = new Date();
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'numeric', day: 'numeric' };
            document.getElementById('date').textContent = now.toLocaleDateString('en-US', dateOptions);
            document.getElementById('time').textContent = now.toLocaleTimeString('en-US');
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);

<<<<<<< HEAD
        function openImgModal(id, date) {
=======
        const allData = [
            { id: 4,  date: 'April 15, 2026',     timestamp: '11:30:59 AM' },
            { id: 3,  date: 'April 1, 2026',      timestamp: '07:21:31 AM' },
            { id: 2,  date: 'March 30, 2026',     timestamp: '09:30:59 AM' },
            { id: 1,  date: 'February 7, 2026',   timestamp: '11:37:09 AM' },
            { id: 8,  date: 'January 22, 2026',   timestamp: '08:15:44 AM' },
            { id: 7,  date: 'January 18, 2026',   timestamp: '02:45:12 PM' },
            { id: 6,  date: 'December 10, 2025',  timestamp: '10:05:33 AM' },
            { id: 5,  date: 'December 3, 2025',   timestamp: '03:22:50 PM' },
            { id: 12, date: 'November 29, 2025',  timestamp: '09:11:07 AM' },
            { id: 11, date: 'November 15, 2025',  timestamp: '01:48:19 PM' },
            { id: 10, date: 'October 30, 2025',   timestamp: '07:55:41 AM' },
            { id: 9,  date: 'October 12, 2025',   timestamp: '04:30:25 PM' },
            { id: 16, date: 'September 28, 2025', timestamp: '11:14:03 AM' },
            { id: 15, date: 'September 10, 2025', timestamp: '06:50:38 AM' },
            { id: 14, date: 'August 22, 2025',    timestamp: '02:17:56 PM' },
            { id: 13, date: 'August 5, 2025',     timestamp: '08:42:10 AM' },
            { id: 20, date: 'July 19, 2025',      timestamp: '10:29:47 AM' },
            { id: 19, date: 'July 4, 2025',       timestamp: '03:05:22 PM' },
            { id: 18, date: 'June 15, 2025',      timestamp: '09:33:55 AM' },
            { id: 17, date: 'June 1, 2025',       timestamp: '12:00:00 PM' },
            { id: 24, date: 'May 20, 2025',       timestamp: '07:48:30 AM' },
            { id: 23, date: 'May 8, 2025',        timestamp: '05:15:14 PM' },
            { id: 22, date: 'April 25, 2025',     timestamp: '01:02:09 PM' },
            { id: 21, date: 'April 10, 2025',     timestamp: '08:58:43 AM' },
        ];

        const PER_PAGE = 4;
        let currentPage = 1;
        let filteredData = [...allData];
        let activeDateFilter = null;

        function renderTable() {
            const start    = (currentPage - 1) * PER_PAGE;
            const pageRows = filteredData.slice(start, start + PER_PAGE);
            const body     = document.getElementById('framesBody');

            body.innerHTML = pageRows.length
                ? pageRows.map(r => `
                    <tr>
                        <td>${r.id}</td>
                        <td>${r.date}</td>
                        <td>${r.timestamp}</td>
                        <td><a class="view-link" href="#" onclick="openImgModal(${r.id},'${r.date}',event)">View Image</a></td>
                    </tr>`).join('')
                : `<tr><td colspan="4" style="padding:20px;color:#888;text-align:center;">No records found.</td></tr>`;

            const total = filteredData.length;
            const s     = total === 0 ? 0 : start + 1;
            const e     = Math.min(start + PER_PAGE, total);
            document.getElementById('showingText').textContent = `Showing ${s}–${e} of ${total} results`;

            renderPagination();
        }

        function renderPagination() {
            const totalPages = Math.max(1, Math.ceil(filteredData.length / PER_PAGE));
            const pag        = document.getElementById('pagination');
            pag.innerHTML    = '';

            if (currentPage <= 1) {
                const s = document.createElement('span');
                s.className = 'page-btn disabled';
                s.textContent = '< Previous Page';
                pag.appendChild(s);
            } else {
                const a = document.createElement('a');
                a.className = 'page-btn';
                a.href = '#';
                a.textContent = '< Previous Page';
                a.onclick = e => { e.preventDefault(); currentPage--; renderTable(); };
                pag.appendChild(a);
            }

            buildPageList(currentPage, totalPages).forEach(p => {
                if (p === '...') {
                    const el = document.createElement('span');
                    el.className = 'page-ellipsis';
                    el.textContent = '...';
                    pag.appendChild(el);
                } else if (p === currentPage) {
                    const s = document.createElement('span');
                    s.className = 'page-num active';
                    s.textContent = p;
                    pag.appendChild(s);
                } else {
                    const a = document.createElement('a');
                    a.className = 'page-num';
                    a.href = '#';
                    a.textContent = p;
                    a.onclick = e => { e.preventDefault(); currentPage = p; renderTable(); };
                    pag.appendChild(a);
                }
            });

            if (currentPage >= totalPages) {
                const s = document.createElement('span');
                s.className = 'page-btn disabled';
                s.textContent = 'Next Page >';
                pag.appendChild(s);
            } else {
                const a = document.createElement('a');
                a.className = 'page-btn';
                a.href = '#';
                a.textContent = 'Next Page >';
                a.onclick = e => { e.preventDefault(); currentPage++; renderTable(); };
                pag.appendChild(a);
            }
        }

        function buildPageList(cur, total) {
            if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
            const set    = new Set([1, total, cur, cur - 1, cur + 1].filter(p => p >= 1 && p <= total));
            const sorted = [...set].sort((a, b) => a - b);
            const result = [];
            sorted.forEach((p, i) => {
                if (i > 0 && p - sorted[i - 1] > 1) result.push('...');
                result.push(p);
            });
            return result;
        }

        function filterTable() {
            const q = document.getElementById('searchInput').value.toLowerCase().trim();
            filteredData = allData.filter(r => {
                const matchSearch = !q || String(r.id).includes(q) || r.date.toLowerCase().includes(q) || r.timestamp.toLowerCase().includes(q);
                const matchDate   = !activeDateFilter || r.date === activeDateFilter;
                return matchSearch && matchDate;
            });
            currentPage = 1;
            renderTable();
        }

        function openDateModal()  { document.getElementById('dateModal').classList.add('open'); }
        function closeDateModal() { document.getElementById('dateModal').classList.remove('open'); }
        function applyDateFilter() {
            const raw = document.getElementById('dateInput').value;
            if (!raw) {
                activeDateFilter = null;
                document.getElementById('filterDateLabel').textContent = 'Select Date';
            } else {
                const d     = new Date(raw + 'T00:00:00');
                const label = d.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
                activeDateFilter = label;
                document.getElementById('filterDateLabel').textContent = label;
            }
            closeDateModal();
            filterTable();
        }

        function openImgModal(id, date, e) {
            e.preventDefault();
>>>>>>> 19a01840268b6b71551fcf7d33d457e8053ca8e1
            document.getElementById('imgModalTitle').textContent = `Captured Frame — ID ${id} | ${date}`;
            document.getElementById('imgModal').classList.add('open');
        }
        function closeImgModal() { document.getElementById('imgModal').classList.remove('open'); }

        ['dateModal', 'imgModal'].forEach(id => {
            document.getElementById(id).addEventListener('click', function(e) {
                if (e.target === this) this.classList.remove('open');
            });
        });
    </script>

</body>
</html>
