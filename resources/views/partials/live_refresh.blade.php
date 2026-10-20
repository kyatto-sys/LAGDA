{{--
    LIVE REFRESH — the page updates itself while you watch.

    Every few seconds the current URL is fetched again (same session, same
    filters) and each [data-refresh] region whose content actually changed
    is swapped in place and given a brief amber flash. Nothing else on the
    page moves: the search box keeps its text, the scroll stays put, and
    charts/canvases are untouched — they live outside the regions.

    Polling pauses while the tab is hidden, while a field is being typed
    in, and while a fetch is already in flight — the page never fights the
    person using it. Regions are matched by ID, so the server renders one
    whole document and the swap still knows which piece is which.

    Rows that navigate on click must bind by delegation (document-level),
    because the listener attached to a row dies with the row when it is
    swapped — admin_verify and admin_accounts already do this.

    Pages opt in with @include('partials.live_refresh'). Pages that poll a
    JSON endpoint of their own (the frames pages) do NOT include this.
--}}
<style>
    [data-refresh].live-flash { animation: liveFlash 1.4s ease-out; }
    @keyframes liveFlash {
        0%   { background: #fde68a; }
        100% { background: transparent; }
    }
</style>
<script>
(function () {
    var INTERVAL_MS = 8000;
    var inFlight = false;

    function regions(root) {
        return Array.prototype.slice.call(root.querySelectorAll('[data-refresh]'));
    }

    function typing() {
        var el = document.activeElement;
        return !!el && (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' || el.tagName === 'SELECT');
    }

    function poll() {
        // Hidden tab: nothing to update for. Focused field: the server's
        // answer would be rendered against the URL's filters, not the text
        // being typed — swapping under the caret is how a live page
        // becomes a nuisance. In flight: one request at a time.
        if (inFlight || document.hidden || typing()) return;

        var mine = regions(document);
        if (!mine.length) return;

        inFlight = true;
        fetch(window.location.href, {
            headers: {
                'X-Live': '1',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html, */*; q=0.01'
            },
            credentials: 'same-origin'
        }).then(function (res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.text();
        }).then(function (html) {
            inFlight = false;
            markLiveUpdated();   // the page has heard from the server
            var fresh = new DOMParser().parseFromString(html, 'text/html');
            var changed = false;
            mine.forEach(function (region) {
                if (!region.id) return;                       // identity comes from the id
                var match = fresh.getElementById(region.id);
                if (!match || match.innerHTML === region.innerHTML) return;
                region.innerHTML = match.innerHTML;
                region.classList.remove('live-flash');
                void region.offsetWidth;                       // restart the animation
                region.classList.add('live-flash');
                changed = true;
            });
            // A hook for any page that rebuilds state of its own (charts,
            // bindings) after a swap.
            if (changed) {
                document.dispatchEvent(new CustomEvent('lagda:live-refreshed'));
            }
        }).catch(function () {
            inFlight = false;   // a dropped request just waits for the next tick
        });
    }

    setInterval(poll, INTERVAL_MS);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) poll();   // catch up the moment the tab is seen again
    });

    // A "last heard from the server" clock, for the pages that show one.
    // Without it a page that has gone quiet looks exactly like one that
    // has nothing new to say — and the admin cannot tell a live screen
    // from a stale one.
    function markLiveUpdated() {
        var stamp = document.getElementById('liveUpdatedAt');
        if (!stamp) return;
        var now = new Date();
        stamp.textContent = now.toLocaleTimeString('en-US', { hour12: false });
    }
    document.addEventListener('DOMContentLoaded', markLiveUpdated);
    markLiveUpdated();
})();
</script>
