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
            <li class="{{ request()->routeIs('guard.flagged') ? 'active' : '' }}">
                <a href="{{ route('guard.flagged') }}"><i class="fa-solid fa-flag"></i><span>Flagged Entries</span>
                    @if(($flaggedCount ?? 0) > 0)
                    <span class="pending-badge">{{ $flaggedCount }}</span>
                    @endif
                </a>
            </li>
            <li class="{{ request()->routeIs('guard.frames') ? 'active' : '' }}">
                <a href="{{ route('guard.frames') }}"><i class="fa-solid fa-camera"></i><span>Captured Frames</span></a>
            </li>
        </ul>
    </div>
</div>
