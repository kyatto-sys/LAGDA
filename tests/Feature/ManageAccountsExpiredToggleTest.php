<?php

use App\Models\Admin;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Hash;

// TEST: MANAGE ACCOUNTS — the All/Expired toggle (the same .type-toggle
// the Records and Flagged pages wear). The Expired view keeps ONLY
// accounts holding at least one vehicle past its validity date — and
// neither that filter nor the search may OR past the other: the whole
// search lives inside one group in index() so a name match cannot drag
// a non-expired row back into the expired list.

beforeEach(function () {
    $admin = Admin::create([
        'name'     => 'Test Admin',
        'email'    => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($admin, 'admin');

    $this->lapsed = User::factory()->create(['name' => 'Lapsed Rider']);
    Vehicle::create([
        'user_id'        => $this->lapsed->id,
        'plate_number'   => 'EXP-001',
        'vehicle_type'   => 'Motorcycle',
        'model'          => 'Wave',
        'color'          => 'Black',
        'status'         => 'approved',
        'sticker_number' => 'S25-001',
        'valid_until'    => now()->subDay()->toDateString(),
    ]);

    $this->current = User::factory()->create(['name' => 'Current Rider']);
    Vehicle::create([
        'user_id'        => $this->current->id,
        'plate_number'   => 'OKK-002',
        'vehicle_type'   => 'Car',
        'model'          => 'Vios',
        'color'          => 'White',
        'status'         => 'approved',
        'sticker_number' => 'S26-002',
        'valid_until'    => now()->addYear()->toDateString(),
    ]);
});

test('the toolbar offers the all/expired toggle', function () {
    $this->get(route('admin.manage_accounts'))
        ->assertOk()
        ->assertSee('toggle-btn')
        ->assertSee('name="view" value="expired"', false)
        ->assertSee('name="view" value="all"', false);
});

test('the default view lists every account and paints the expired date red', function () {
    $this->get(route('admin.manage_accounts'))
        ->assertOk()
        ->assertSee('Lapsed Rider')
        ->assertSee('Current Rider')
        // The red date is the whole lapsed mark now — the clock badge
        // that used to sit beside it is gone by request.
        ->assertSee('is-expired')
        ->assertDontSee('expired-badge');
});

test('the expired view keeps only accounts with an expired vehicle', function () {
    $this->get(route('admin.manage_accounts', ['view' => 'expired']))
        ->assertOk()
        ->assertSee('Lapsed Rider')
        ->assertDontSee('Current Rider');
});

test('search cannot or its way past the expired filter', function () {
    // A non-expired account that MATCHES the search must still stay out
    // of the expired view.
    $this->get(route('admin.manage_accounts', ['view' => 'expired', 'search' => 'Current']))
        ->assertOk()
        ->assertDontSee('Current Rider');

    // While the expired account remains findable within it.
    $this->get(route('admin.manage_accounts', ['view' => 'expired', 'search' => 'Lapsed']))
        ->assertOk()
        ->assertSee('Lapsed Rider');
});
