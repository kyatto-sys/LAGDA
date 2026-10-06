{{--
    Shared by every admin page whose Print button hands the admin a PDF.

    The link opts in with data-print-pdf: rather than simply showing the PDF
    and leaving the admin to hunt for the print icon on the PDF toolbar, the
    tab is opened and the print dialog is fired for them.

    Chrome does not reliably announce a PDF with a load event, so print is
    attempted on load AND once more after a grace period — whichever runs
    first wins and the other becomes a no-op. If the tab cannot be opened
    (pop-up blocked) this returns false and the link's own href runs, so the
    PDF is never lost. The tab itself is deliberately left open: it is both
    the fallback when print() is refused and the document just printed.
--}}
<script>
    function printPdfNow(url) {
        var w = window.open(url, '_blank');
        if (!w) return false;

        var printed = false;
        function fire() {
            if (printed || w.closed) return;
            printed = true;
            try {
                w.focus();
                w.print();
            } catch (e) {
                // Viewer refused (still rendering, or no print support):
                // the PDF is already open in the tab, so nothing is lost.
            }
        }

        w.addEventListener('load', function () { setTimeout(fire, 500); });
        setTimeout(fire, 2500);
        return true;
    }

    document.addEventListener('click', function (e) {
        var link = e.target && e.target.closest ? e.target.closest('[data-print-pdf]') : null;
        if (!link) return;
        if (printPdfNow(link.href)) e.preventDefault();
    });
</script>
