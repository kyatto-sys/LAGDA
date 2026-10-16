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

            <!-- Page Title -->
            <h2 class="page-title">Monthly Vehicle Summary</h2>

            <!-- Filters -->
            <form method="GET" action="{{ route('admin.dashboard') }}" class="filters-row dashboard-filters" id="dashboard-filter-form">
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
                    <div class="stat-value">{{ $averageDaily ?? 0 }} vehicles/day</div>
                </div>
            </div>

            <!-- Table + Chart Row -->
            <div class="data-row">

                <!-- Daily Log Calendar -->
                <div class="table-section" id="dashboard-table" data-refresh>
                    <div class="chart-title">Daily Vehicle Calendar ({{ $monthName ?? 'April' }} {{ $year ?? '2026' }})</div>
                    <div class="calendar-grid" style="display:grid;grid-template-columns:repeat(7,1fr);gap:6px;">
                        @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $dow)
                            <div class="calendar-dow" style="text-align:center;font-weight:700;font-size:11px;color:#fff;background:#8B0000;padding:4px;border-radius:4px;">{{ $dow }}</div>
                        @endforeach
                        @for ($blank = 0; $blank < ($firstDayOfWeek ?? 0); $blank++)
                            <div class="calendar-blank"></div>
                        @endfor
                        @foreach($dailyLogs as $log)
                            <div class="calendar-day" style="min-height:58px;border:1px solid #e6e3dd;border-radius:6px;padding:4px;text-align:center;background:#fff;">
                                <div style="font-size:11px;font-weight:600;color:#555;">{{ $log->day }}</div>
                                <div style="font-size:13px;font-weight:700;color:#8B0000;margin-top:4px;">{{ number_format($log->total) }}</div>
                                <div style="font-size:9px;color:#888;">vehicles</div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Pie Chart -->
                <div class="chart-section">
                    <div class="chart-title">Entry Type of Vehicles</div>
                    <canvas id="vehicleTypeChart" width="220" height="220"></canvas>
                    <div class="chart-legend">
                        <div class="legend-item"><span class="dot motorcycle"></span> Motorcycle <strong>{{ $motorcyclePct ?? 0 }}%</strong></div>
                        <div class="legend-item"><span class="dot car"></span> Car <strong>{{ $carPct ?? 0 }}%</strong></div>
                        <div class="legend-item"><span class="dot tricycle"></span> Tricycle <strong>{{ $tricyclePct ?? 0 }}%</strong></div>
                        <div class="legend-item"><span class="dot ebike"></span> E-Bike <strong>{{ $eBikePct ?? 0 }}%</strong></div>
                    </div>
                </div>

            </div>

            <!-- Additional Analytics -->
            <div class="data-row" style="margin-top:16px;">
                <div class="table-section">
                    <div class="chart-title">Daily Entries ({{ $monthName ?? 'April' }} {{ $year ?? '2026' }})</div>
                    <canvas id="dailyEntriesChart" width="420" height="200"></canvas>
                </div>

                <div class="chart-section">
                    <div class="chart-title">Denied Scans</div>
                    <canvas id="deniedReasonsChart" width="220" height="220"></canvas>
                    <div class="chart-legend">
                        @php $deniedColors = ['#dc2626', '#e67e22', '#7c3aed', '#0f766e', '#2563eb']; $di = 0; @endphp
                        @forelse($deniedReasonCounts as $reason => $count)
                            <div class="legend-item">
                                <span class="dot" style="background: {{ $deniedColors[$di % count($deniedColors)] }};"></span>
                                {{ $reason }} <strong>{{ $count }}</strong>
                            </div>
                            @php $di++; @endphp
                        @empty
                            <div class="legend-item">No denied scans this month.</div>
                        @endforelse
                    </div>
                    <div style="font-size:12px;font-weight:600;color:#333;margin-top:8px;">Total denied: {{ $deniedTotal }}</div>
                </div>
            </div>

            </div>
        </div>
    </div>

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

        // Pie chart
        const ctx = document.getElementById('vehicleTypeChart').getContext('2d');
        new Chart(ctx, {
            type: 'pie',
            data: {
                labels: ['Motorcycle', 'Car', 'Tricycle', 'E-Bike'],
                datasets: [{
                    data: [{{ $motorcyclePct ?? 0 }}, {{ $carPct ?? 0 }}, {{ $tricyclePct ?? 0 }}, {{ $eBikePct ?? 0 }}],
                    backgroundColor: ['#8B0000', '#e67e22', '#2563eb', '#16a34a'],
                    borderWidth: 1,
                    borderColor: '#fff'
                }]
            },
            options: {
                plugins: {
                    legend: { display: false }
                },
                responsive: false
            }
        });

        // Daily entries chart
        try {
            const dailyCtx = document.getElementById('dailyEntriesChart').getContext('2d');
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
                    responsive: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        } catch (e) {}

        // Denied scans chart
        try {
            const deniedCtx = document.getElementById('deniedReasonsChart').getContext('2d');
            const deniedLabels = {{ \Illuminate\Support\Js::from(($deniedReasonCounts ?? collect())->keys()->values()) }};
            const deniedData = {{ \Illuminate\Support\Js::from(($deniedReasonCounts ?? collect())->values()->values()) }};
            new Chart(deniedCtx, {
                type: 'doughnut',
                data: {
                    labels: deniedLabels,
                    datasets: [{
                        data: deniedData,
                        backgroundColor: ['#dc2626', '#e67e22', '#7c3aed', '#0f766e', '#2563eb'],
                        borderWidth: 1,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: false,
                    plugins: { legend: { display: false } }
                }
            });
        } catch (e) {}
    </script>

</body>
</html>