{{--
    ADMIN PAGE: Stress Test — runs the 2000-vehicle/day scenario on the live
    database and reports how long the two heaviest paths take. Seeds, times,
    then cleans up after itself.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Stress Test</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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

                <h2 class="page-title">Stress Test</h2>

                <p style="font-size: 13px; color: #555; margin-bottom: 18px;">
                    Seeds <strong>2000 vehicles</strong> and a month of entry traffic
                    (2000 entries/day), times the sticker reminder command and the
                    dashboard aggregation, then cleans up. Takes about 15–30 seconds.
                </p>

                <form method="GET" action="{{ route('admin.stress_test') }}" style="margin-bottom: 22px;">
                    <input type="hidden" name="run" value="1">
                    <button type="submit" class="btn-export" style="font-size: 13px; padding: 0 18px; height: 36px;">
                        <i class="fa-solid fa-bolt"></i> Run Stress Test
                    </button>
                </form>

                @if($results)
                    <div class="detail-section" style="max-width: 520px;">
                        <div class="detail-section-title">Results</div>
                        <div class="detail-row">
                            <span class="detail-label">Vehicles seeded</span>
                            <span class="detail-value">{{ number_format($results['vehicles']) }}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Entries seeded</span>
                            <span class="detail-value">{{ number_format($results['entries']) }}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Sticker reminder command</span>
                            <span class="detail-value">{{ $results['reminder_seconds'] }}s</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Dashboard aggregation</span>
                            <span class="detail-value">{{ $results['dashboard_seconds'] }}s</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Finished at</span>
                            <span class="detail-value">{{ $results['finished_at'] }}</span>
                        </div>
                    </div>
                @endif

            </div>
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
    </script>

</body>
</html>
