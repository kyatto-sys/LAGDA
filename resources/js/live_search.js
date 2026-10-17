/**
 * Search filters the table as you type — on every page with a search box.
 *
 * Each of those pages had its own inline copy of this, and every copy had the
 * same flaw: form.submit() navigated, the navigation threw the caret away, so
 * the first pause mid-word reloaded the page and the rest of the word was
 * typed into a document that no longer existed. The list filtered once,
 * badly, and then stopped following the reader — which is exactly what an
 * automatic filter must never do.
 *
 * So this does the filtering IN PLACE: on a pause in typing it fetches the
 * page the box would have submitted to, parses it off-screen, and repaints
 * only the regions auto_refresh.js already marks with `data-refresh` (the
 * table, and the tab bar where there is one). Nothing else moves — the caret
 * stays where the reader left it, the scroll stays put, and no page is
 * re-downloaded to change ten rows. The address bar is then rewritten to the
 * filtered URL, so the result is still shareable and the auto-refresher keeps
 * polling the same thing the reader is looking at.
 *
 * A page whose results are NOT marked (the captured-frames pages, which carry
 * hundreds of photographs, and the QR board) still submits the form and
 * navigates as before — for those, an in-place search would repaint nothing
 * at all, which is worse than a reload.
 *
 * Like auto_refresh.js this is a module a page opts into with its @vite list.
 * The listener is delegated from document rather than bound per input, so a
 * region swap by the refresher can never leave an unbound box behind.
 */

const INPUT_SELECTOR = '.live-search-input';

/** A page searches in place only if its results are one of these — the same
 *  regions auto_refresh repaints. The sidebar badges alone do not count:
 *  swapping those and leaving the table stale would look like a search that
 *  silently did nothing. `.logs-table` is the student dashboard's entry log —
 *  the one reader-facing list whose region wraps its table directly instead
 *  of the admin `.data-table` / `.table-section` classes. `.qr-table` is the
 *  guest-slot board, whose rows carry the slot data as attributes rather
 *  than the admin classes. */
const TABLE_SELECTOR = '[data-refresh].table-section, [data-refresh] .data-table, [data-refresh] .logs-table, [data-refresh] .qr-table';

const REGION_SELECTOR = '[data-refresh]';

/** Long enough that one hand's burst of typing is one request, short enough
 *  that the list feels like it follows the typing rather than waits for it. */
const DEBOUNCE_MS = 350;

const FOCUS_KEY = 'lagda:live-search:focus';

let timer = null;

/** The newest keystroke wins: an older reply arriving late must not paint
 *  over a newer one, so it is aborted the moment the next one starts. */
let controller = null;

/** The search the page is already showing. Only a change to it is worth a
 *  request — the box being touched with the same words in it is not. */
function appliedSearch() {
    return new URL(window.location.href).searchParams.get('search') ?? '';
}

/** Elements marked for refreshing, in document order (same set the
 *  auto-refresher keeps current). */
function regions() {
    return Array.from(document.querySelectorAll(REGION_SELECTOR)).filter((el) => el.id);
}

/** Repaint the marked regions from a freshly fetched copy of the page. */
async function searchInPlace(input) {
    const url = new URL(window.location.href);
    if (input.value) {
        url.searchParams.set('search', input.value);
    } else {
        url.searchParams.delete('search');
    }

    if (controller) {
        controller.abort();
    }
    controller = new AbortController();

    try {
        const res = await fetch(url, {
            headers: { 'X-Lagda-Refresh': '1', 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store',
            credentials: 'same-origin',
            signal: controller.signal,
        });
        if (!res.ok) {
            return;
        }

        const fresh = new DOMParser().parseFromString(await res.text(), 'text/html');

        for (const el of regions()) {
            const replacement = fresh.getElementById(el.id);
            if (!replacement) {
                continue;
            }
            // Swap only what actually changed — an identical region is not
            // worth resetting (the box inside it, anything JS set up in it).
            if (el.outerHTML !== replacement.outerHTML) {
                el.replaceWith(document.importNode(replacement, true));
            }
        }

        // The address bar now describes what is on screen: shareable, and the
        // next auto-refresh tick polls the same filtered page.
        history.replaceState(null, '', url);
    } catch (e) {
        // Aborted by a newer keystroke, or offline. The list on screen is the
        // last true answer; the next pause in typing asks again.
    }
}

/** Send it. A page with searchable regions repaints itself in place; one
 *  without them falls back to navigating, as it always did. */
function send(input) {
    const form = input.closest('form');
    if (!form || input.value === appliedSearch()) {
        return;
    }

    if (document.querySelector(TABLE_SELECTOR)) {
        searchInPlace(input);
        return;
    }

    // Navigation fallback: the caret does not survive a page load, so it is
    // parked in sessionStorage and put back by restoreCaret() below.
    sessionStorage.setItem(FOCUS_KEY, input.name || '1');
    form.submit();
}

document.addEventListener('input', (event) => {
    const input = event.target;
    if (!input.matches || !input.matches(INPUT_SELECTOR)) {
        return;
    }
    clearTimeout(timer);
    timer = setTimeout(() => send(input), DEBOUNCE_MS);
});

/** The Search button and the Enter key navigate too, and whoever pressed one
 *  is still reading the same box. (The in-place search cannot be caught here
 *  — it uses fetch, not a submit — so only the navigation path needs this.) */
document.addEventListener('submit', (event) => {
    const input = event.target.querySelector(INPUT_SELECTOR);
    if (input) {
        sessionStorage.setItem(FOCUS_KEY, input.name || '1');
    }
});

/** Back into the box, caret at the end of what was already typed. */
function restoreCaret() {
    const wanted = sessionStorage.getItem(FOCUS_KEY);
    if (wanted === null) {
        return;
    }
    sessionStorage.removeItem(FOCUS_KEY);

    // By name first: Flagged carries a hidden input of the same name for its
    // tab, and focusing that would swallow the next keystroke silently.
    const boxes = Array.from(document.querySelectorAll(INPUT_SELECTOR));
    const input = boxes.find((box) => box.name === wanted) ?? boxes[0];
    if (!input) {
        return;
    }

    input.focus({ preventScroll: true });
    const end = input.value.length;
    try {
        input.setSelectionRange(end, end);
    } catch (e) {
        // A box type that cannot hold a selection. Focus alone still leaves
        // the reader typing into the right place.
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', restoreCaret, { once: true });
} else {
    restoreCaret();
}
