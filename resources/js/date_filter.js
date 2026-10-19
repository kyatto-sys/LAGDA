/**
 * The date filter answers to a refresh: start over.
 *
 * The filter lives in the URL (?date=...) — it has to, so the server renders
 * the filtered table and the auto-refresher keeps polling the same view. But
 * that same URL meant a refresh kept filtering: the guard refreshed expecting
 * the list to start over and got the same few rows back, and on a phone —
 * where the clear button beside the chip was already fighting for width —
 * there was no way out of a date picked a moment ago.
 *
 * So the ONE navigation that means "again, from the top" — a RELOAD — drops
 * date and page and starts over. Picking a date is a navigation of its own
 * (type "navigate") and keeps it; a shared or restored link (back_forward)
 * keeps it too. Only an actual refresh resets.
 *
 * Safe next to the auto-refreshers: this page refreshes its regions with
 * fetch (no document, no scripts), and the pages the middleware reloads
 * whole are the ones without a date filter's home regions. Like the other
 * modules this one self-boots — the page opts in with its @vite list.
 */

(function () {
    var type;
    try {
        var entries = performance.getEntriesByType ? performance.getEntriesByType('navigation') : [];
        type = entries[0] && entries[0].type;
    } catch (e) {
        return;
    }

    if (type !== 'reload') {
        return;
    }

    var url = new URL(window.location.href);
    if (!url.searchParams.has('date') && !url.searchParams.has('page')) {
        return;
    }

    url.searchParams.delete('date');
    url.searchParams.delete('page');
    window.location.replace(url.toString());
})();
