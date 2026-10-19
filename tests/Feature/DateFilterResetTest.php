<?php

use Illuminate\Support\Facades\File;

// THE DATE FILTER ANSWERS TO A REFRESH. The filter lives in the URL so the
// server renders the filtered table — which also meant a refresh handed the
// guard the same few rows back when they were refreshing to start over. On a
// phone the toolbar was the second half of the trap: the search box, its
// magnifier and the date chip filled the row exactly, and the clear button
// beside the chip had nowhere left to go, so the one control meant to undo
// the filter was the one a thumb could not reach. These pin both halves —
// the module that drops date/page on a real reload, and the wrap that keeps
// the chip (and its X) on screen at every width.

test('the guard pages load the module that drops the date filter on refresh', function () {
    foreach (['guard_records', 'guard_frames'] as $view) {
        $blade = File::get(resource_path("views/auth/{$view}.blade.php"));

        expect($blade, "{$view} must opt into date_filter.js")
            ->toContain('resources/js/date_filter.js');
    }
});

test('the reload-drop module strips date and page only on a real refresh', function () {
    $js = File::get(resource_path('js/date_filter.js'));

    // Only a reload resets: picking a date is its own navigation and must
    // keep the filter.
    expect($js)->toContain("type !== 'reload'");
    expect($js)->toContain("searchParams.delete('date')");
    expect($js)->toContain("searchParams.delete('page')");
    expect($js)->toContain('location.replace');
});

test('the toolbar lets the date chip wrap instead of squeezing the clear button off', function () {
    $css = File::get(resource_path('css/admin_main.css'));

    // .filters-left wraps when the row runs out of width …
    expect(preg_match('/\.filters-left\s*\{[^}]*flex-wrap:\s*wrap/s', $css))
        ->toBe(1);

    // … and the chip (which carries the X) keeps its size while the search
    // input gives way.
    expect(preg_match('/\.date-filter\s*\{[^}]*flex-shrink:\s*0/s', $css))
        ->toBe(1);
});
