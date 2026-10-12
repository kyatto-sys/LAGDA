{{--
    PARTIAL: The INACTIVITY WARNING bar — appears if the student is inactive
    for 9 minutes (logs out at 10 min). Hides on any activity (mouse move,
    click, key press, touch) and never shows on mobile.
--}}
@if (session('inactivity_warning'))
<div id="inactivity-bar" style="position:fixed;top:0;left:0;right:0;z-index:9999;background:#8B0000;color:#fff;text-align:center;padding:10px 20px;font-size:14px;font-weight:600;">
    You will be logged out due to inactivity. Move your mouse to stay connected.
    <button onclick="dismissInactivityBar()" style="margin-left:16px;background:rgba(255,255,255,0.2);border:none;color:#fff;padding:4px 12px;border-radius:4px;cursor:pointer;">Dismiss</button>
</div>
<style>
    @media (max-width: 768px) {
        #inactivity-bar { display: none !important; }
    }
</style>
<script>
    (function () {
        var bar = document.getElementById('inactivity-bar');
        if (!bar) return;

        function dismissInactivityBar() {
            bar.style.transition = 'opacity 0.3s';
            bar.style.opacity = '0';
            setTimeout(function () { bar.remove(); }, 300);
        }

        // Any activity (mouse move, click, key press, touch) hides the bar.
        ['mousemove', 'click', 'keydown', 'touchstart', 'wheel'].forEach(function (evt) {
            window.addEventListener(evt, dismissInactivityBar, { passive: true, once: true });
        });

        // Expose for the inline onclick handler.
        window.dismissInactivityBar = dismissInactivityBar;
    })();
</script>
@endif
