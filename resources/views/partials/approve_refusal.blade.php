{{--
    THE REFUSAL POPUP — Verify Documents.

    Approve and Reject answer with a flashed message, and the refusal used
    to be swallowed: the page came back looking exactly as it had before the
    click, which read as a button that did not press. This is the panel's own
    dialog (the same box as the Delete Account one) with the reason inside.

    The overlay is rendered ALREADY OPEN, so the message reaches the admin
    even before the script runs; the script only adds the ways out — the OK
    button, a click on the dark backdrop, and Escape. The OK is a link, so
    it still works (a reload) with scripting off.
--}}
@if(session('error'))
    <div class="modal-overlay active" id="approveRefusalModal">
        <div class="modal-box">
            <div class="modal-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <h3 class="modal-title">Cannot Process Request</h3>
            <p class="modal-text" id="approveRefusalText">{{ session('error') }}</p>
            <div class="modal-actions">
                <a href="{{ url()->current() }}" class="modal-btn modal-btn-confirm" onclick="closeApproveRefusal(event)">OK</a>
            </div>
        </div>
    </div>

    <script>
        function closeApproveRefusal(e) {
            if (e) e.preventDefault();
            var m = document.getElementById('approveRefusalModal');
            if (m) m.classList.remove('active');
        }
        document.addEventListener('DOMContentLoaded', function () {
            var m = document.getElementById('approveRefusalModal');
            if (!m) return;
            m.addEventListener('click', function (e) {
                if (e.target === this) closeApproveRefusal();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') closeApproveRefusal();
            });
        });
    </script>
@endif
