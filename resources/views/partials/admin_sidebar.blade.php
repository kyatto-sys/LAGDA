{{--
    PARTIAL: The admin SIDEBAR (works on all admin pages) — the navigation menu: Dashboard, Verify, Accounts, Records, Flagged, QR, Frames, Update Password. Has a pending badge from the view composer.
--}}
<div class="sidebar">
    <div class="sidebar-header">
        <span class="sidebar-title">Menu</span>
        <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Close sidebar">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <div class="sidebar-top">
        <div class="sidebar-group-label">Reports</div>
        <ul>
            <li class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-chart-simple"></i><span>Monthly Summary</span></a>
            </li>
        </ul>

        <div class="sidebar-divider"></div>
        <div class="sidebar-group-label">Records</div>
        <ul>
            <li class="{{ request()->routeIs('admin.manage_records') ? 'active' : '' }}">
                <a href="{{ route('admin.manage_records') }}"><i class="fa-solid fa-address-card"></i><span>Manage Records</span></a>
            </li>
            <li class="{{ request()->routeIs('admin.flagged_entries') ? 'active' : '' }}">
                <a href="{{ route('admin.flagged_entries') }}">
                    <i class="fa-solid fa-flag"></i>
                    <span>Flagged Entries</span>
                    {{-- The wrapper always renders, even at zero, so the
                         auto-refresh has an element to swap: the badge appearing
                         from nothing is itself the thing an admin needs to
                         notice. The inner span is hidden at zero rather than
                         omitted so that a count dropping to zero has something
                         to hide. --}}
                    <span id="nav-flagged-badge" data-refresh><span class="pending-badge{{ ($flaggedCount ?? 0) > 0 ? '' : ' is-empty' }}">{{ $flaggedCount ?? 0 }}</span></span>
                </a>
            </li>
            <li class="{{ request()->routeIs('admin.verify_document') || request()->routeIs('admin.verify_detail') ? 'active' : '' }}">
                <a href="{{ route('admin.verify_document') }}">
                    <i class="fa-solid fa-file-circle-check"></i>
                    <span>Verify Document</span>
                    <span id="nav-pending-badge" data-refresh><span class="pending-badge{{ ($pendingCount ?? 0) > 0 ? '' : ' is-empty' }}">{{ $pendingCount ?? 0 }}</span></span>
                </a>
            </li>
        </ul>

        <div class="sidebar-divider"></div>
        <div class="sidebar-group-label">Accounts</div>
        <ul>
            <li class="{{ request()->routeIs('admin.manage_accounts') || request()->routeIs('admin.manage_accounts.show') ? 'active' : '' }}">
                <a href="{{ route('admin.manage_accounts') }}"><i class="fa-solid fa-users"></i><span>Manage Accounts</span></a>
            </li>
        </ul>

        <div class="sidebar-divider"></div>
        <div class="sidebar-group-label">System</div>
        <ul>
            <li class="{{ request()->routeIs('admin.temp_qrcode') ? 'active' : '' }}">
                <a href="{{ route('admin.temp_qrcode') }}"><i class="fa-solid fa-qrcode"></i><span>Temporary QR Code</span></a>
            </li>
            <li class="{{ request()->routeIs('admin.captured_frames') ? 'active' : '' }}">
                <a href="{{ route('admin.captured_frames') }}"><i class="fa-solid fa-camera"></i><span>Captured Frames</span></a>
            </li>
        </ul>
    </div>

    <div class="sidebar-bottom">
        <div class="sidebar-divider"></div>
        <ul>
            <li class="{{ request()->routeIs('admin.update_password') ? 'active' : '' }}">
                <a href="{{ route('admin.update_password') }}"><i class="fa-solid fa-key"></i><span>Update Password</span></a>
            </li>
        </ul>
    </div>
</div>