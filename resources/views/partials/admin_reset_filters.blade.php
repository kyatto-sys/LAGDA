{{-- Every admin list page wears this, so a page behaves the same way
     everywhere: a refreshed page comes back to the default view. Whatever
     was filtering the list — search, date, tab, type, month, and the page
     number the filter created — is dropped from the URL, so reloading
     always shows everything again.

     Only a reload is caught here: clicking a link or submitting a form
     keeps its filter exactly as it was. And because the redirect below
     lands as a "navigate" rather than a "reload", this can only ever fire
     once per refresh — it cannot loop. --}}
<script>
    (function () {
        try {
            var nav = performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
            if (!nav || nav.type !== 'reload') return;
            var url = new URL(window.location.href);
            if (!url.search) return;
            url.search = '';
            window.location.replace(url.toString());
        } catch (e) {}
    })();
</script>
