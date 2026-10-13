/**
 * Keeps a page's DATA current without reloading the page.
 *
 * A full reload would close any open dialog, throw away the scroll position
 * and the caret in the search box, and re-download the whole page each time —
 * on the same slow link the photo page already budgets for. So instead this
 * fetches the current URL, parses it off-screen, and swaps ONLY the regions an
 * editor marked with `data-refresh`. Nothing else on the page is touched:
 * an open modal stays open, the scroll stays where it was, and the search box
 * keeps what was typed in it.
 *
 * Usage, in the view:
 *
 *     <div id="my-table" data-refresh> ...rows... </div>
 *
 * The id is how the fresh copy is found in the fetched document, so it must be
 * unique on the page. The element does not have to be a table — anything that
 * shows changing data will do, including the sidebar's count badge.
 *
 * Deliberately NOT applied to the captured-frames pages: they carry hundreds
 * of photographs, so fetching the page to repaint one row would cost far more
 * than the poller they already have. Nor to the scan page, which is a live
 * input surface mid-scan.
 */

const REGION_SELECTOR = '[data-refresh]';

/** How often to look. Generous: this is a convenience, not a live feed, and a
 *  person reading a list would rather see a row a moment late than watch rows
 *  shift under them while they are mid-sentence. */
const INTERVAL_MS = Number(window.LAGDA_REFRESH_MS) || 30000;

/** Everything below the fold of the sweep — the first tick is deliberately
 * deferred so a page load is not competing with itself. */
const FIRST_TICK_DELAY_MS = 4000;

/** Phrases typed into a form that are still a form's business, not ours. */
const TYPING_SELECTOR = 'input[type="text"], input[type="search"], input[type="date"], input:not([type]), textarea, select';

let timer = null;
let inFlight = false;

/** Elements marked for refreshing, in document order. */
function regions() {
    return Array.from(document.querySelectorAll(REGION_SELECTOR)).filter((el) => el.id);
}

/**
 * Why not right now, if at all.
 *
 * Each of these is a case where swapping the page out from under someone
 * would lose something they were in the middle of — and every one of them is
 * a thing an admin does several times an hour without thinking about it.
 */
function reasonToHold() {
    if (document.hidden) {
        return 'the tab is in the background';
    }
    if (document.querySelector('.modal-overlay.active')) {
        return 'a dialog is open';
    }
    const focused = document.activeElement;
    if (focused && focused.matches && focused.matches(TYPING_SELECTOR)) {
        return 'the caret is in a form';
    }
    return null;
}

/** Fetch the current page and repaint the marked regions. Never throws. */
async function tick() {
    if (inFlight) {
        return;
    }

    const held = reasonToHold();
    if (held) {
        return;
    }

    inFlight = true;
    try {
        const res = await fetch(window.location.href, {
            headers: { 'X-Lagda-Refresh': '1', 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store',
            credentials: 'same-origin',
        });
        if (!res.ok) {
            return;
        }

        const fresh = new DOMParser().parseFromString(await res.text(), 'text/html');
        let painted = 0;

        for (const el of regions()) {
            const replacement = fresh.getElementById(el.id);
            if (!replacement) {
                continue;
            }
            // Swap only what actually changed. Re-writing an identical region
            // would reset anything inside it that JavaScript had set up, and
            // would make the page twitch every thirty seconds for no reason.
            if (el.outerHTML !== replacement.outerHTML) {
                el.replaceWith(document.importNode(replacement, true));
                painted++;
            }
        }

        if (painted) {
            document.dispatchEvent(new CustomEvent('lagda:refreshed', { detail: { painted } }));
        }
    } catch (e) {
        // Offline, DNS gone, tower down. The next tick tries again; there is
        // nothing to tell the person looking at the page, because the data
        // they are reading is still the data that was true a moment ago.
    } finally {
        inFlight = false;
    }
}

export function startAutoRefresh() {
    // When the full-page auto-refresh is active, the partial region swap is
    // redundant and would fight it, so stand down.
    if (window.LAGDA_FULL_REFRESH) {
        return;
    }
    if (timer || !regions().length) {
        return;
    }
    timer = setInterval(tick, INTERVAL_MS);
    setTimeout(tick, FIRST_TICK_DELAY_MS);
    // Coming back to the tab is the moment the data is most stale and the
    // person most likely to act on it.
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            tick();
        }
    });
}

// Self-booting: these pages are standalone documents that pull in their own
// assets with a bare @vite(...) in <head>, so a page opts in by adding the
// module to that list. Nothing else to remember, nothing to call by hand.
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', startAutoRefresh, { once: true });
} else {
    startAutoRefresh();
}