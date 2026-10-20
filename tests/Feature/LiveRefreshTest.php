<?php

use App\Models\Admin;
use App\Models\Guard;
use Illuminate\Support\Facades\Hash;

// TEST: LIVE REFRESH — every opted-in page ships the shared polling
// script and carries data-refresh regions with ids for it to swap.
// The polling itself is browser code (it cannot run here); what the
// server owes is the include and a real region, and that is exactly
// what these tests pin. Pages that poll a JSON endpoint of their own
// (the frames pages) must NOT carry the generic poller — two pollers
// on one page would fetch the same page twice per tick.

test('every admin list page carries the live refresh script and its regions', function () {
    $admin = Admin::create([
        'name'     => 'Live Refresh Admin',
        'email'    => 'live-refresh@admin.test',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($admin, 'admin');

    foreach ([
        route('admin.dashboard'),
        route('admin.verify_document'),
        route('admin.manage_records'),
        route('admin.manage_accounts'),
        route('admin.flagged_entries'),
        route('admin.temp_qrcode'),
    ] as $path) {
        $response = $this->get($path);

        $response->assertOk();
        // the shared partial's fingerprint — its event name only exists
        // in live_refresh.blade.php
        $response->assertSee('lagda:live-refreshed');
        // and at least one swappable region
        $response->assertSee('data-refresh');
    }
});

test('the verify table region is ided so the swap can find it', function () {
    $admin = Admin::create([
        'name'     => 'Live Refresh Admin',
        'email'    => 'live-refresh@admin.test',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($admin, 'admin');

    // The id is the region's identity across fetches — the whole design
    // (server renders one document, JS matches pieces by id) stands on it.
    // escape=false: the needle itself carries double quotes.
    $this->get(route('admin.verify_document'))
        ->assertOk()
        ->assertSee('id="verify-table" data-refresh', false);
});

test('the guard records page carries the live refresh script', function () {
    $guard = Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $this->get(route('guard.records'))
        ->assertOk()
        ->assertSee('lagda:live-refreshed')
        ->assertSee('id="guard-records-table" data-refresh', false);   // quotes: don't escape
});

test('the frames pages keep their own poller and skip the generic one', function () {
    $admin = Admin::create([
        'name'     => 'Live Refresh Admin',
        'email'    => 'live-refresh@admin.test',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($admin, 'admin');
    $this->get(route('admin.captured_frames'))
        ->assertOk()
        ->assertDontSee('lagda:live-refreshed');

    $guard = Guard::factory()->create();
    $this->actingAs($guard, 'guard');
    $this->get(route('guard.frames'))
        ->assertOk()
        ->assertDontSee('lagda:live-refreshed');
});
