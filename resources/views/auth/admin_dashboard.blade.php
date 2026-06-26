<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Monthly Summary</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    @vite(['resources/css/admin_main.css'])
    @vite(['resources/css/header_sidebar.css'])
</head>
<body>

    <!-- Header -->
    <div class="header">
        <div class="logo">
            <img src="{{ asset('images/logo.png') }}" alt="BatStateU Logo">
        </div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <p>Logging Automation for Gate-entry Data Acquisition System | Admin Panel</p>
        </div>
        <div class="header-right">
            <div class="datetime">
                <span id="date"></span><br>
                <span id="time"></span>
            </div>
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fa-solid fa-circle-user"></i>
                </div>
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
            <li class="active"><a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-chart-simple"></i><span>Monthly Summary</span></a></li>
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
            <li><a href="{{ route('admin.captured_frames') }}"><i class="fa-solid fa-camera"></i><span>Captured Frames</span></a></li>
        </ul>
    </div>

    <div class="sidebar-bottom">
        <div class="sidebar-divider"></div>
        <ul>
            <li><a href="{{ route('admin.update_password') }}">
                <i class="fa-solid fa-key"></i><span>Update Password</span>
            </a></li>
        </ul>
    </div>
</div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="records-panel">

            <!-- Page Title -->
            <h2 class="page-title">Monthly Vehicle Summary</h2>

            <!-- Filters -->
            <div class="filters">
                <div class="filter-group">
                    <label>Select Month:</label>
                    <div class="select-wrapper">
                        <i class="fa-solid fa-calendar-days"></i>
                        <select name="month" id="month-select">
                            <option value="1">January</option>
                            <option value="2">February</option>
                            <option value="3">March</option>
                            <option value="4" selected>April</option>
                            <option value="5">May</option>
                            <option value="6">June</option>
                            <option value="7">July</option>
                            <option value="8">August</option>
                            <option value="9">September</option>
                            <option value="10">October</option>
                            <option value="11">November</option>
                            <option value="12">December</option>
                        </select>
                        <i class="fa-solid fa-chevron-down arrow"></i>
                    </div>
                </div>
                <div class="filter-group">
                    <label>Select Year:</label>
                    <div class="select-wrapper">
                        <i class="fa-solid fa-calendar-days"></i>
                        <select name="year" id="year-select">
                            <option value="2024">2024</option>
                            <option value="2025">2025</option>
                            <option value="2026" selected>2026</option>
                        </select>
                        <i class="fa-solid fa-chevron-down arrow"></i>
                    </div>
                </div>
                <button class="btn-search">Search</button>
            </div>

            <!-- Stat Cards -->
            <div class="stat-cards">
                <div class="stat-card">
                    <div class="stat-label">Total Vehicles This Month<br>(April 2026)</div>
                    <div class="stat-value">3,720</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Number of Days in Month</div>
                    <div class="stat-value">30</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Average Daily Vehicles<br>(April 2026)</div>
                    <div class="stat-value">124 vehicles/day</div>
                </div>
            </div>

            <!-- Table + Chart Row -->
            <div class="data-row">

                <!-- Daily Log Table -->
                <div class="table-section">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Day</th>
                                <th>Total Vehicles</th>
                            </tr>
                        </thead>
                        <tbody>
                            {{-- Real data loop (replace placeholder below when backend is ready) --}}
                            @forelse($dailyLogs ?? [] as $log)
                            <tr>
                                <td>{{ $log->day }}</td>
                                <td>{{ $log->total }}</td>
                            </tr>
                            @empty
                            {{-- Placeholder rows --}}
                            <tr><td>1</td><td>120</td></tr>
                            <tr><td>2</td><td>132</td></tr>
                            <tr><td>3</td><td>109</td></tr>
                            <tr><td>4</td><td>113</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    <!-- Pagination -->
                    <div class="pagination-row">
                        <span class="showing-text">Showing 1–4 of 8 results</span>
                        <div class="pagination">
                            <span class="page-btn disabled">&lt; Previous Page</span>
                            <span class="page-num active">1</span>
                            <a href="#" class="page-num">2</a>
                            <a href="#" class="page-num">3</a>
                            <span class="page-ellipsis">...</span>
                            <a href="#" class="page-num">31</a>
                            <span class="page-btn disabled">Next Page &gt;</span>
                        </div>
                    </div>
                </div>

                <!-- Pie Chart -->
                <div class="chart-section">
                    <div class="chart-title">Entry Type of Vehicles</div>
                    <canvas id="vehicleTypeChart" width="220" height="220"></canvas>
                    <div class="chart-legend">
                        <div class="legend-item"><span class="dot motorcycle"></span> Motorcycle <strong>60%</strong></div>
                        <div class="legend-item"><span class="dot car"></span> Car <strong>35%</strong></div>
                        <div class="legend-item"><span class="dot tricycle"></span> Tricycle <strong>3%</strong></div>
                    </div>
                </div>

            </div>

            </div>
        </div>
    </div>

    <script>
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
                labels: ['Motorcycle', 'Car', 'Tricycle'],
                datasets: [{
                    data: [60, 35, 3],
                    backgroundColor: ['#8B0000', '#c0392b', '#d4a0a0'],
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
    </script>

</body>
</html>