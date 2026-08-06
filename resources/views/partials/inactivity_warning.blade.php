{{--
    PARTIAL: Ang INACTIVITY WARNING modal — lalabas kung 9 minutong walang ginawa ang estudyante (mag-logout sa 10 min).
--}}
@if (session('inactivity_warning'))
<div id="inactivity-bar" style="position:fixed;top:0;left:0;right:0;z-index:9999;background:#8B0000;color:#fff;text-align:center;padding:10px 20px;font-size:14px;font-weight:600;">
    You will be logged out due to inactivity. Move your mouse to stay connected.
    <button onclick="document.getElementById('inactivity-bar').remove()" style="margin-left:16px;background:rgba(255,255,255,0.2);border:none;color:#fff;padding:4px 12px;border-radius:4px;cursor:pointer;">Dismiss</button>
</div>
@endif
