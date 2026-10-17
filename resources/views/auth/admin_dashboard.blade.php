{{--
    ADMIN PAGE (Home): The dashboard with STATISTICS — daily entry chart for the month, daily average, and pie chart of vehicle types.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Monthly Summary</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    @vite(['resources/css/admin_main.css', 'resources/js/auto_refresh.js'])
    @vite(['resources/css/header_sidebar.css'])
</head>
<body>

    <!-- Header -->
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
                <div class="user-avatar">
                    <i class="fa-solid fa-circle-user"></i>
                </div>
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

        <!-- Main Content -->
        <div class="main-content">
            <div class="records-panel">

            <!-- Title + month/year filters, on one line so the summary starts
                 above the fold instead of spending a row on two dropdowns. -->
            <div class="dashboard-head">
            <h2 class="page-title">Monthly Vehicle Summary</h2>

                <a href="{{ route('admin.stress_test') }}" class="btn-export" style="margin-left: auto; flex-shrink: 0;">
                    <i class="fa-solid fa-bolt"></i> Stress Test
                </a>

            <!-- Filters -->
            <form method="GET" action="{{ route('admin.dashboard') }}" class="filters-row dashboard-filters list-toolbar" id="dashboard-filter-form">
                <div class="filter-group">
                    <label>Select Month:</label>
                    <div class="custom-select" id="month-custom-select">
                        <input type="hidden" name="month" id="month-input" value="{{ $month ?? now()->month }}">
                        <div class="custom-select-trigger" tabindex="0" role="button" aria-haspopup="listbox" aria-expanded="false">
                            <i class="fa-solid fa-calendar-days"></i>
                            <span class="custom-select-value">{{ Carbon\Carbon::createFromDate(null, $month ?? now()->month)->format('F') }}</span>
                            <i class="fa-solid fa-chevron-down arrow"></i>
                        </div>
                        <div class="custom-select-dropdown" role="listbox" aria-label="Select month">
                            @php
                                $maxMonth = (int) $year === (int) now()->year ? (int) now()->month : 12;
                            @endphp
                            @for ($m = 1; $m <= $maxMonth; $m++)
                                <div class="custom-select-option {{ (int)($month ?? now()->month) === $m ? 'selected' : '' }}" data-value="{{ $m }}" role="option" aria-selected="{{ (int)($month ?? now()->month) === $m ? 'true' : 'false' }}">
                                    {{ Carbon\Carbon::createFromDate(null, $m)->format('F') }}
                                </div>
                            @endfor
                        </div>
                    </div>
                </div>
                <div class="filter-group">
                    <label>Select Year:</label>
                    <div class="custom-select" id="year-custom-select">
                        <input type="hidden" name="year" id="year-input" value="{{ $year ?? now()->year }}">
                        <div class="custom-select-trigger" tabindex="0" role="button" aria-haspopup="listbox" aria-expanded="false">
                            <i class="fa-solid fa-calendar-days"></i>
                            <span class="custom-select-value">{{ $year ?? now()->year }}</span>
                            <i class="fa-solid fa-chevron-down arrow"></i>
                        </div>
                        <div class="custom-select-dropdown" role="listbox" aria-label="Select year">
                            @php
                                $latestYear   = (int) now()->year;
                                $earliestYear = $latestYear - 1;
                                $selectedYear = (int) ($year ?? $latestYear);
                                if ($selectedYear > $latestYear || $selectedYear < $earliestYear) {
                                    $selectedYear = $latestYear;
                                }
                            @endphp
                            @for ($y = $latestYear; $y >= $earliestYear; $y--)
                                <div class="custom-select-option {{ $selectedYear === $y ? 'selected' : '' }}" data-value="{{ $y }}" role="option" aria-selected="{{ $selectedYear === $y ? 'true' : 'false' }}">
                                    {{ $y }}
                                </div>
                            @endfor
                        </div>
                    </div>
                </div>
            </form>
            </div>

            <!-- Stat Cards -->
            <div class="stat-cards" id="dashboard-stats" data-refresh>
                <div class="stat-card">
                    <div class="stat-label">Total Vehicles This Month<br>({{ $monthName ?? 'April' }} {{ $year ?? '2026' }})</div>
                    <div class="stat-value">{{ number_format($totalVehicles ?? 0) }}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Number of Days in Month</div>
                    <div class="stat-value">{{ $daysInMonth ?? 30 }}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Average Daily Vehicles<br>({{ $monthName ?? 'April' }} {{ $year ?? '2026' }})</div>
                    <div class="stat-value">{{ $averageDaily ?? 0 }}<span class="stat-unit"> vehicles/day</span></div>
                </div>
                <div class="stat-card stat-card--flagged">
                    <div class="stat-label">Flagged Entries This Month<br>({{ $monthName ?? 'April' }} {{ $year ?? '2026' }})</div>
                    <div class="stat-value">{{ number_format($flaggedTotal ?? 0) }}</div>
                </div>
            </div>

            <!-- Calendar + Vehicle Mix -->
            <div class="dash-grid">

                <!-- Daily Log Calendar -->
                <section class="dash-card" id="dashboard-table" data-refresh>
                    <div class="dash-card-head">
                        <div class="chart-title">Daily Vehicle Calendar</div>
                        <span class="card-chip">{{ $monthName ?? 'April' }} {{ $year ?? '2026' }}</span>
                    </div>
                    <div class="calendar-grid">
                        @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $i => $dowName)
                            <div class="calendar-dow{{ $i === 0 || $i === 6 ? ' is-weekend' : '' }}">{{ $dowName }}</div>
                        @endforeach
                        @for ($blank = 0; $blank < ($firstDayOfWeek ?? 0); $blank++)
                            <div class="calendar-blank"></div>
                        @endfor
                        @foreach($dailyLogs as $log)
                            <div class="calendar-day {{ $log->total > 0 ? 'has-entries' : 'is-empty' }} heat-{{ $log->heat }}{{ $log->weekend ? ' is-weekend' : '' }}{{ $log->isToday ? ' is-today' : '' }}">
                                <span class="calendar-day-num">{{ $log->day }}</span>
                                <span class="calendar-day-count">{{ number_format($log->total) }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="calendar-foot">
                        <span class="calendar-foot-stat"><strong>{{ number_format($activeDays ?? 0) }}</strong> of {{ $daysInMonth ?? 30 }} days had entries</span>
                        {{-- The scale, with the numbers written on it. A row
                             of swatches alone only says "these colours, in
                             this order"; it leaves the reader to work out
                             where one band ends and the next begins, which
                             is what the colours could not be read for. The
                             bands are the ones DashboardController assigns
                             and they are entry counts. --}}
                        <span class="calendar-scale">
                            <span class="scale-key"><i class="scale-0"></i>0</span>
                            <span class="scale-key"><i class="scale-1"></i>1–9</span>
                            <span class="scale-key"><i class="scale-2"></i>10–19</span>
                            <span class="scale-key"><i class="scale-3"></i>20+</span>
                            <em class="scale-caption">entries per day</em>
                        </span>
                    </div>
                </section>

                <!-- Vehicle Mix -->
                <section class="dash-card">
                    <div class="dash-card-head">
                        <div class="chart-title">Entry Type of Vehicles</div>
                        <span class="card-chip" id="vehicle-mix-chip" data-refresh>{{ number_format($totalVehicles ?? 0) }} vehicles</span>
                    </div>
                    <div class="chart-box">
                        <canvas id="vehicleTypeChart"></canvas>
                    </div>
                    <div class="chart-legend" id="vehicle-mix-legend" data-refresh>
                        <div class="legend-item"><span class="dot motorcycle"></span> Motorcycle <strong>{{ $motorcyclePct ?? 0 }}%</strong></div>
                        <div class="legend-item"><span class="dot car"></span> Car <strong>{{ $carPct ?? 0 }}%</strong></div>
                        <div class="legend-item"><span class="dot tricycle"></span> Tricycle <strong>{{ $tricyclePct ?? 0 }}%</strong></div>
                        <div class="legend-item"><span class="dot ebike"></span> E-Bike <strong>{{ $eBikePct ?? 0 }}%</strong></div>
                    </div>
                </section>

            </div>

            <!-- Daily Trend + Flagged Entries -->
            <div class="dash-grid">
                <section class="dash-card">
                    <div class="dash-card-head">
                        <div class="chart-title">Daily Entries</div>
                        <span class="card-chip">{{ $monthName ?? 'April' }} {{ $year ?? '2026' }}</span>
                    </div>
                    <div class="chart-box chart-box--bar">
                        <canvas id="dailyEntriesChart"></canvas>
                    </div>
                    @if(($peakCount ?? 0) > 0)
                        <div class="chart-note" id="daily-entries-note" data-refresh>Busiest day: <strong>{{ $peakDay }}</strong> — {{ number_format($peakCount) }} vehicles</div>
                    @else
                        <div class="chart-note" id="daily-entries-note" data-refresh>No entries recorded this month.</div>
                    @endif
                </section>

                <section class="dash-card">
                    <div class="dash-card-head">
                        <div class="chart-title">Flagged Entries</div>
                        <span class="card-chip" id="flagged-chip" data-refresh>{{ number_format($flaggedTotal ?? 0) }} flagged</span>
                    </div>
                    <div class="chart-box">
                        <canvas id="flaggedReasonsChart"></canvas>
                    </div>
                    {{-- The same shape the denied card had, now counting what
                         the Flagged Entries page holds for this month:
                         re-entries and refusals by their reason, gate
                         bypasses left out with the tab that leaves them out. --}}
                    <div class="chart-legend" id="flagged-legend" data-refresh>
                        @php $flagColors = ['#dc2626', '#e67e22', '#7c3aed', '#0f766e', '#2563eb']; $di = 0; @endphp
                        @forelse($flaggedReasonCounts as $reason => $count)
                            <div class="legend-item">
                                <span class="dot" style="background: {{ $flagColors[$di % count($flagColors)] }};"></span>
                                {{ $reason }} <strong>{{ $count }}</strong>
                            </div>
                            @php $di++; @endphp
                        @empty
                            <div class="legend-item">No flagged entries this month.</div>
                        @endforelse
                    </div>
                </section>
            </div>

            </div>
        </div>
    </div>

    @include('partials.admin_reset_filters')

    <script>
        // Custom select dropdowns
        document.querySelectorAll('.custom-select').forEach(function (select) {
            const trigger = select.querySelector('.custom-select-trigger');
            const dropdown = select.querySelector('.custom-select-dropdown');
            const options = select.querySelectorAll('.custom-select-option');
            const hiddenInput = select.querySelector('input[type="hidden"]');
            const valueLabel = select.querySelector('.custom-select-value');
            const form = document.getElementById('dashboard-filter-form');

            function closeAll() {
                document.querySelectorAll('.custom-select.open').forEach(function (s) {
                    s.classList.remove('open');
                    s.querySelector('.custom-select-trigger').setAttribute('aria-expanded', 'false');
                });
            }

            trigger.addEventListener('click', function (e) {
                e.stopPropagation();
                const isOpen = select.classList.contains('open');
                closeAll();
                if (!isOpen) {
                    select.classList.add('open');
                    trigger.setAttribute('aria-expanded', 'true');
                }
            });

            trigger.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    trigger.click();
                }
            });

            options.forEach(function (option) {
                option.addEventListener('click', function () {
                    options.forEach(function (o) {
                        o.classList.remove('selected');
                        o.setAttribute('aria-selected', 'false');
                    });
                    option.classList.add('selected');
                    option.setAttribute('aria-selected', 'true');
                    hiddenInput.value = option.getAttribute('data-value');
                    valueLabel.textContent = option.textContent.trim();
                    closeAll();
                    form.submit();
                });
            });

            document.addEventListener('click', function (e) {
                if (!select.contains(e.target)) {
                    closeAll();
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closeAll();
                }
            });
        });

        // Live clock
        function updateDateTime() {
            const now = new Date();
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'numeric', day: 'numeric' };
            document.getElementById('date').textContent = now.toLocaleDateString('en-US', dateOptions);
            document.getElementById('time').textContent = now.toLocaleTimeString('en-US');
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);

        // Every chart is RESPONSIVE: it fills the .chart-box it sits in, so a
        // wide column gets a wide chart and a stacked phone column gets a
        // narrower one, instead of the canvas keeping its pixel width and
        // pushing the page sideways.
        const CHART_TEXT = { color: '#666', font: { size: 10 } };

        function contextOf(id) {
            const el = document.getElementById(id);
            return el ? el.getContext('2d') : null;
        }

        // Vehicle mix pie
        try {
            const ctx = contextOf('vehicleTypeChart');
            const mixData = [{{ $motorcyclePct ?? 0 }}, {{ $carPct ?? 0 }}, {{ $tricyclePct ?? 0 }}, {{ $eBikePct ?? 0 }}];
            if (ctx) {
                if (mixData.every((v) => !v)) {
                    const box = ctx.canvas.parentElement;
                    if (box) {
                        box.insertAdjacentHTML('beforeend',
                            '<div class="chart-empty">No vehicles entered<br>this month</div>');
                        ctx.canvas.style.display = 'none';
                    }
                } else {
                    new Chart(ctx, {
                        type: 'pie',
                        data: {
                            labels: ['Motorcycle', 'Car', 'Tricycle', 'E-Bike'],
                            datasets: [{
                                data: mixData,
                                backgroundColor: ['#8B0000', '#e67e22', '#2563eb', '#16a34a'],
                                borderWidth: 1,
                                borderColor: '#fff'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false },
                                tooltip: { enabled: true }
                            }
                        }
                    });
                }
            }
        } catch (e) {}

        // Daily entries chart
        try {
            const dailyCtx = contextOf('dailyEntriesChart');
            if (dailyCtx) {
                new Chart(dailyCtx, {
                    type: 'bar',
                    data: {
                        labels: {{ \Illuminate\Support\Js::from(range(1, max(1, count($dailyChartCounts ?? [])))) }},
                        datasets: [{
                            label: 'Entries',
                            data: {{ \Illuminate\Support\Js::from($dailyChartCounts ?? []) }},
                            backgroundColor: '#0f766e',
                            borderRadius: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { display: false } },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: Object.assign({ precision: 0 }, CHART_TEXT),
                                grid: { color: '#eee' }
                            },
                            x: {
                                ticks: Object.assign({ autoSkip: true, maxTicksLimit: 16, maxRotation: 0 }, CHART_TEXT),
                                grid: { display: false }
                            }
                        }
                    }
                });
            }
        } catch (e) {}

        // Flagged entries chart
        try {
            const flaggedCtx = contextOf('flaggedReasonsChart');
            const flaggedLabels = {{ \Illuminate\Support\Js::from(($flaggedReasonCounts ?? collect())->keys()->values()) }};
            const flaggedData = {{ \Illuminate\Support\Js::from(($flaggedReasonCounts ?? collect())->values()->values()) }};
            // Reason -> colour, matching the flag chips on the Flagged Entries
            // table so a slice and its row read as the same thing.
            const reasonColors = {
                'Coding day': '#7c3aed',
                'Multiple Entry': '#2563eb',
                'Expired sticker': '#dc2626',
                'Expired account': '#dc2626',
                'Gate Bypass (No QR Scan)': '#0f766e',
                'Not recorded': '#6b7280'
            };
            if (flaggedCtx && flaggedData.length) {
                new Chart(flaggedCtx, {
                    type: 'doughnut',
                    data: {
                        labels: flaggedLabels,
                        datasets: [{
                            data: flaggedData,
                            backgroundColor: flaggedLabels.map(l => reasonColors[l] || '#6b7280'),
                            borderWidth: 1,
                            borderColor: '#fff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: { enabled: true }
                        },
                        cutout: '58%'
                    }
                });
            } else if (flaggedCtx) {
                // Nothing was flagged this month. An empty doughnut reads as a
                // broken chart, so the box says what it means instead.
                const box = flaggedCtx.canvas.parentElement;
                if (box) {
                    box.insertAdjacentHTML('beforeend',
                        '<div class="chart-empty">No flagged entries<br>this month</div>');
                    flaggedCtx.canvas.style.display = 'none';
                }
            }
        } catch (e) {}
    </script>

</body>
</html>