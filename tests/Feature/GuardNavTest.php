<?php

// ============================================================
// TEST: GUARD MOBILE NAVIGATION + the picture popup's close control.
//
// The guard's bottom nav is the only navigation there is on a phone, so a
// page it does not link to is a page a guard cannot reach at the gate.
// ============================================================

use App\Models\Guard;
use App\Models\CapturedFrame;
use Illuminate\Support\Facades\Storage;

// Every tab the guard can open, by the route that renders it.
function guardTabs(): array
{
    return [
        'Manage Records' => route('guard.records'),
        'Scan QR Code' => route('guard.scan_qr'),
        'Captured Frames' => route('guard.frames'),
        'Account' => route('guard.password'),
    ];
}

test('every guard tab offers the account page in the mobile navigation', function () {
    $guard = Guard::factory()->create(['email' => 'gate@lagda.edu']);

    foreach (guardTabs() as $label => $url) {
        $nav = $this->actingAs($guard, 'guard')->get($url)->assertOk()->getContent();

        // Pull out the bottom nav alone: the same links appear in other
        // parts of the page, and only the nav is under test here.
        preg_match('#<nav class="guard-nav">.*?</nav>#s', $nav, $m);
        expect($m[0] ?? '', "no mobile nav on {$label}")->toContain('href="' . route('guard.password') . '"');
        expect($m[0] ?? '', "no Account label on {$label}")->toContain('>Account</span>');
    }
});

test('the mobile navigation offers the same four links on every guard tab', function () {
    $guard = Guard::factory()->create(['email' => 'gate2@lagda.edu']);

    $links = collect(guardTabs())
        ->map(function ($url) use ($guard) {
            preg_match(
                '#<nav class="guard-nav">.*?</nav>#s',
                $this->actingAs($guard, 'guard')->get($url)->assertOk()->getContent(),
                $m
            );

            preg_match_all('#href="([^"]+)"#', $m[0] ?? '', $found);

            return collect($found[1])->sort()->values()->all();
        })
        ->unique();

    // One set of links, whichever tab you are standing on — so a guard on a
    // phone never has to remember which page hides which link.
    expect($links->count())->toBe(1);
    expect($links->first())->toHaveCount(4);
});

test('the picture popup closes with an X in the corner', function () {
    Storage::disk('public')->put('frames/x.jpg', 'x');
    CapturedFrame::create([
        'camera_name' => 'Gate Camera',
        'image_path' => 'frames/x.jpg',
        'captured_date' => now()->toDateString(),
        'captured_time' => now()->format('H:i:s'),
    ]);

    $nav = Guard::factory()->create(['email' => 'gate3@lagda.edu']);

    foreach ([route('guard.frames'), route('admin.captured_frames')] as $url) {
        $html = $url === route('guard.frames')
            ? $this->actingAs($nav, 'guard')->get($url)->assertOk()->getContent()
            : $this->actingAs(\App\Models\Admin::create([
                'name' => 'A', 'email' => 'a@lagda.edu',
                'password' => \Illuminate\Support\Facades\Hash::make('password'),
            ]), 'admin')->get($url)->assertOk()->getContent();

        // The corner control, and no labelled button left underneath the
        // photo — closing is a glance and a tap.
        expect($html, $url)->toContain('class="img-modal-close"');
        expect($html, $url)->toContain('fa-xmark');
        expect($html, $url)->not->toContain('btn-close-img');
    }
});
