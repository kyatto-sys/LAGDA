<?php

use Illuminate\Support\Facades\File;

// THE ADMIN CHROME IS ONE CHROME. Both detail pages (Account Detail and
// Request Detail) render the public registration form, so they load
// vehicleRegistration.css — and that stylesheet carries its own
// `.header { position: relative; z-index: 1 }` plus a body font override.
// Loaded after header_sidebar.css at equal specificity, it used to win: on
// those two pages the header stopped sticking to the top and fell under the
// sidebar overlay, so they read as a different layout from the rest of the
// panel. admin_verify_show.css is the page-context override and loads LAST
// on both pages — these tests pin that ordering and the restored rules, so a
// future re-ordering of @vite lists or a rewrite of the override cannot
// quietly bring the odd header back.

test('the override that restores the admin chrome is in place', function () {
    $css = File::get(resource_path('css/admin_verify_show.css'));

    // The header is sticky again and stays above the page.
    expect($css)->toContain('position: sticky !important');
    expect($css)->toContain('z-index: 100 !important');

    // The body keeps the panel's font and grey, not the public form's.
    expect($css)->toContain("font-family: Arial, sans-serif !important");
    expect($css)->toContain('background-color: #f0f0f0 !important');
});

test('both detail pages load the override after the stylesheet it cancels', function () {
    foreach (['admin_accounts_show', 'admin_verify_show'] as $view) {
        $blade = File::get(resource_path("views/auth/{$view}.blade.php"));

        $collider = strpos($blade, 'vehicleRegistration.css');
        $override = strpos($blade, 'admin_verify_show.css');

        expect($collider, "{$view} must still load vehicleRegistration.css")->not->toBeFalse();
        expect($override, "{$view} must still load admin_verify_show.css")->not->toBeFalse();
        expect($collider, "{$view}: admin_verify_show.css must come after vehicleRegistration.css")
            ->toBeLessThan($override);
    }
});
