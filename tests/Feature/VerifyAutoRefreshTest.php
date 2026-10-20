<?php

use App\Models\Admin;
use App\Models\RegistrationRequest;
use Illuminate\Support\Facades\Hash;

// TEST: THE VERIFY DOCUMENTS PAGE KEEPS ITSELF CURRENT.
//
// The list page already repainted its table every few seconds, but said
// nothing about it — a quiet screen and a stale one looked the same. The
// DETAIL page had no refresh at all: it carries data-refresh regions in
// the sidebar, so the full-page reload was never injected either, and the
// status the admin was reading could be minutes out of date.
//
// Both pages now refresh, and both say so, with the time the page last
// heard from the server.

beforeEach(function () {
    $this->admin = Admin::create([
        'name'     => 'Test Admin',
        'email'    => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($this->admin, 'admin');
});

test('the verify list repaints itself, and says nothing about it', function () {
    $page = $this->get(route('admin.verify_document'))->assertOk();

    // The table is a refresh region...
    $page->assertSee('id="verify-table"', false);
    $page->assertSee('data-refresh', false);
    // ...the poller is on the page...
    $page->assertSee('lagda:live-refreshed', false);
    // ...and nothing on screen announces it. The refresh is quiet: a note
    // about it only ever competed with the page title.
    $page->assertDontSee('live-indicator', false);
    $page->assertDontSee('Auto-refreshes every 8s', false);
});

test('the verify detail repaints itself, and says nothing about it', function () {
    $req = RegistrationRequest::create([
        'user_id' => null,
        'type'    => 'registration',
        'status'  => 'pending',
        'form_data' => [
            'sr_code'        => '23-77777',
            'first_name'     => 'Juan',
            'last_name'      => 'Cruz',
            'gsuite_account' => 'juan.cruz@g.batstate-u.edu.ph',
            'plate_number'   => 'ILY143',
            'vehicle_type'   => 'Motorcycle',
        ],
    ]);

    $page = $this->get(route('admin.verify_detail', $req->id))->assertOk();

    // The whole request is a refresh region — the status, the form, the
    // buttons: if another admin approves it, this page follows.
    $page->assertSee('id="verify-detail"', false);
    $page->assertSee('data-refresh', false);
    // The poller is on the page...
    $page->assertSee('lagda:live-refreshed', false);
    // ...and nothing on screen announces it.
    $page->assertDontSee('live-indicator', false);
    $page->assertDontSee('Auto-refreshes every 8s', false);
});
