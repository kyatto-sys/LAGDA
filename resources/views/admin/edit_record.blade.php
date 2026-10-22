{{--
    ADMIN PAGE: The EDIT form for an entry record — where the admin modifies the details of a recorded entry.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Edit Record</title>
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
                <h1>Batangas State University - JPLPC Malvar</h1>
                <p>Logging Automation for Gate-entry Data Acquisition System | Admin Panel</p>
            </div>
        </div>
        <div class="header-right">
            <div class="user-info">
                <div class="user-avatar"><i class="fa-solid fa-circle-user"></i></div>
                <div class="user-name">Hello<br><strong>{{ auth('admin')->user()->name ?? 'Admin' }}!</strong></div>
            </div>
            <div class="datetime">
                <span id="date"></span><br><span id="time"></span>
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
                    <li class="active"><a href="{{ route('admin.manage_records') }}"><i class="fa-solid fa-address-card"></i><span>Manage Records</span></a></li>
                    <li><a href="{{ route('admin.flagged_entries') }}"><i class="fa-solid fa-flag"></i><span>Flagged Entries</span>
                        @if(($flaggedCount ?? 0) > 0)
                        <span class="pending-badge">{{ $flaggedCount }}</span>
                        @endif
                    </a></li>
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
                    <li><a href="{{ route('admin.update_password') }}"><i class="fa-solid fa-key"></i><span>Update Password</span></a></li>
                </ul>
            </div>
        </div>

        <div class="main-content">
            <div class="records-panel">

                <h2 class="page-title">Edit Record</h2>

                <form method="POST" action="{{ route('admin.manage_records.update', $entryRecord) }}">
                    @csrf
                    @method('PUT')

                    <div class="filters-row">
                        <div class="filters-left filters-left-wrap">
                            <div class="filter-group">
                                <label>SR Code</label>
                                <div class="select-wrapper">
                                    <input type="text" name="sr_code" value="{{ old('sr_code', $entryRecord->sr_code) }}" required>
                                </div>
                            </div>
                            <div class="filter-group">
                                <label>Full Name</label>
                                <div class="select-wrapper">
                                    <input type="text" name="full_name" value="{{ old('full_name', $entryRecord->full_name) }}" required>
                                </div>
                            </div>
                            <div class="filter-group">
                                <label>Department</label>
                                <div class="select-wrapper">
                                    <input type="text" name="dept" value="{{ old('dept', $entryRecord->dept) }}" required>
                                </div>
                            </div>
                            <div class="filter-group">
                                <label>Vehicle Type</label>
                                <div class="select-wrapper">
                                    <select name="vehicle_type" required>
                                        <option value="Car" {{ $entryRecord->vehicle_type === 'Car' ? 'selected' : '' }}>Car</option>
                                        <option value="Motorcycle" {{ $entryRecord->vehicle_type === 'Motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                                        <option value="Tricycle" {{ $entryRecord->vehicle_type === 'Tricycle' ? 'selected' : '' }}>Tricycle</option>
                                        {{-- "Others" is not a choice any more. A record that
                                             was filed under it keeps the option, so
                                             editing it does not silently retype the
                                             vehicle as a Car. --}}
                                        @if($entryRecord->vehicle_type === 'Others')
                                            <option value="Others" selected>Others</option>
                                        @endif
                                    </select>
                                    <i class="fa-solid fa-chevron-down arrow"></i>
                                </div>
                            </div>
                            <div class="filter-group">
                                <label>Entry Date</label>
                                <div class="select-wrapper">
                                    <i class="fa-solid fa-calendar-days"></i>
                                    <input type="date" name="entry_date" value="{{ old('entry_date', $entryRecord->entry_date->format('Y-m-d')) }}" required>
                                </div>
                            </div>
                            <div class="filter-group">
                                <label>Entry Time</label>
                                <div class="select-wrapper">
                                    <input type="time" name="entry_time" value="{{ old('entry_time', $entryRecord->entry_time) }}" required>
                                </div>
                            </div>
                            <div class="filter-group">
                                <label>Sticker No.</label>
                                <div class="select-wrapper">
                                    <input type="text" name="sticker_no" value="{{ old('sticker_no', $entryRecord->sticker_no) }}" required>
                                </div>
                            </div>
                            <div class="filter-group">
                                <label>Sticker Validity</label>
                                <div class="select-wrapper">
                                    <select name="sticker_validity" required>
                                        <option value="Valid" {{ $entryRecord->sticker_validity === 'Valid' ? 'selected' : '' }}>Valid</option>
                                        <option value="Invalid" {{ $entryRecord->sticker_validity === 'Invalid' ? 'selected' : '' }}>Invalid</option>
                                        <option value="Expired" {{ $entryRecord->sticker_validity === 'Expired' ? 'selected' : '' }}>Expired</option>
                                    </select>
                                    <i class="fa-solid fa-chevron-down arrow"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-search">Update Record</button>
                        <a href="{{ route('admin.manage_records') }}" class="btn-search btn-cancel">Cancel</a>
                    </div>
                </form>

                @if ($errors->any())
                    <div class="error-box">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

            </div>
        </div>
    </div>

    <script>
        function updateDateTime() {
            const now = new Date();
            document.getElementById('date').textContent = now.toLocaleDateString('en-US', { weekday:'long', year:'numeric', month:'numeric', day:'numeric' });
            document.getElementById('time').textContent = now.toLocaleTimeString('en-US');
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);
    </script>

</body>
</html>
