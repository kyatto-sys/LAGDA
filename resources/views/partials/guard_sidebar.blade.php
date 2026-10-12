{{--
    PARTIAL: The guard SIDEBAR — the navigation of guard pages: Scan QR, Records, Frames.
--}}
<div class="sidebar">
    <div class="sidebar-header">
        <span class="sidebar-title">Menu</span>
        <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Close sidebar">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <div class="sidebar-top">
        <div class="sidebar-group-label">Management</div>
        <ul>
            <li class="{{ request()->routeIs('guard.records') ? 'active' : '' }}">
                <a href="{{ route('guard.records') }}"><i class="fa-solid fa-folder"></i><span>Manage Records</span></a>
            </li>
            <li class="{{ request()->routeIs('guard.scan_qr') ? 'active' : '' }}">
                <a href="{{ route('guard.scan_qr') }}"><i class="fa-solid fa-qrcode"></i><span>Scan QR Code</span></a>
            </li>
            <li class="{{ request()->routeIs('guard.frames') ? 'active' : '' }}">
                <a href="{{ route('guard.frames') }}"><i class="fa-solid fa-camera"></i><span>Captured Frames</span></a>
            </li>
        </ul>

        <div class="sidebar-divider"></div>
        <div class="sidebar-group-label">Account</div>
        <ul>
            <li class="{{ request()->routeIs('guard.password') ? 'active' : '' }}">
                <a href="{{ route('guard.password') }}"><i class="fa-solid fa-key"></i><span>Update Account</span></a>
            </li>
        </ul>
    </div>
</div>
