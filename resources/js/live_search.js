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
 * So this does two things and nothing else:
 *
 *   1. On a pause in typing, submit the box's own form — the server-side
 *      filter the page already has, with no button to press. The whole form
 *      goes, so a date filter, a tab and a search all travel together.
 *
 *   2. Put the caret back after that navigation, from sessionStorage. Typing
 *      continues as though nothing happened, which is the entire point: the
 *      reader is mid-query and losing their place is the one thing that makes
 *      a live search feel broken.
 *
 * Like auto_refresh.js this is a module a page opts into with its @vite list.
 * The listener is delegated from document rather than bound per input, so a
 * region swap by the refresher can never leave an unbound box behind.
 */

const INPUT_SELECTOR = '.live-search-input';

/** Long enough that one hand's burst of typing is one request, short enough
 *  that the list feels like it follows the typing rather than waits for it. */
const DEBOUNCE_MS = 350;

const FOCUS_KEY = 'lagda:live-search:focus';

let timer = null;

/** The search the page is already showing. Only a change to it is worth a
 *  round trip — the box being touched with the same words in it is not. */
function appliedSearch() {
    return new URL(window.location.href).searchParams.get('search') ?? '';
}

/** Send it. Read the focus key before navigating: sessionStorage survives
 *  the navigation, the caret does not. */
function send(input) {
    const form = input.closest('form');
    if (!form || input.value === appliedSearch()) {
        return;
    }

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
 *  is still reading the same box. (The programmatic submit above cannot be
 *  caught here — form.submit() fires no submit event — so it sets the key
 *  itself.) */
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
