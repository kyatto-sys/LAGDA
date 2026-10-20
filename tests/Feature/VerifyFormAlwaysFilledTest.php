<?php

use App\Helpers\RegistrationFormBackfill;
use App\Models\Admin;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Hash;

// TEST: A FORM THE ADMIN READS IS NEVER A HOLE — the verify screen, Manage
// Account's profile view, and the printed PDF all draw the same form_data,
// and form_data alone is full of legitimate gaps (a renewal posts only the
// fields the student may change; a carry-over field exists only if some
// earlier application carried it). One helper fills every gap: this record,
// over the account's earlier approved applications, over the account, with
// '—' closing whatever is left — and the PDF floors its printed values the
// same way while keeping plate_number raw for its matchups.

test('the backfill layers record, history, account, then a display floor', function () {
    $user = User::factory()->create([
        'name'    => 'Maria Clara Santos',
        'email'   => '23-11111@g.batstate-u.edu.ph',
        'sr_code' => '23-11111',
    ]);
    RegistrationRequest::create([
        'user_id'   => $user->id,
        'type'      => 'registration',
        'status'    => 'approved',
        'documents' => [],
        'form_data' => [
            'first_name'     => 'Maria',
            'middle_name'    => 'Clara',
            'last_name'      => 'Santos',
            'sr_code'        => '23-11111',
            'gsuite_account' => 'maria.santos@g.batstate-u.edu.ph',
            'contact_number' => '09171234567',
        ],
    ]);

    // This application carries only what its student posted.
    $filled = RegistrationFormBackfill::fill(['plate_number' => 'ABC-123'], $user);

    // 1. this record wins
    expect($filled['plate_number'])->toBe('ABC-123');
    // 2. history fills what this record never posted
    expect($filled['first_name'])->toBe('Maria')
        ->and($filled['gsuite_account'])->toBe('maria.santos@g.batstate-u.edu.ph')
        ->and($filled['contact_number'])->toBe('09171234567');
    // 3. the account floors what no record ever held
    expect($filled['sr_code'])->toBe('23-11111');
    // and the floor closes the rest
    expect($filled['full_address_street'])->toBe('—')
        ->and($filled['vehicle_type'])->toBe('—')
        ->and($filled['guardian_name'])->toBe('—');

    // floor: false leaves holes open for the PDF — and plate raw for matching
    $raw = RegistrationFormBackfill::fill(['plate_number' => 'ABC-123'], $user, null, floor: false);
    expect($raw)->not->toHaveKey('full_address_street');
});

test('the verify screen draws a complete form from a near-empty record', function () {
    $admin = Admin::create([
        'name'     => 'Test Admin',
        'email'    => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($admin, 'admin');

    // An account whose renewal was filed with nothing but the plate — the
    // reported shape: no names, no GSuite, no contact, no address on it.
    $user = User::factory()->create([
        'name'    => 'José Rizal Mercado',
        'email'   => '23-67240@g.batstate-u.edu.ph',
        'sr_code' => '23-67240',
    ]);
    $req = RegistrationRequest::create([
        'user_id'   => $user->id,
        'type'      => 'renewal',
        'status'    => 'pending',
        'documents' => [],
        'form_data' => ['plate_number' => 'MIN-001'],
    ]);

    $this->get(route('admin.verify_detail', $req->id))
        ->assertOk()
        // name block from the account, split into its three fields
        ->assertSee('value="José"', false)
        ->assertSee('value="Rizal"', false)
        ->assertSee('value="Mercado"', false)
        // SR + GSuite from the account
        ->assertSee('23-67240', false)
        ->assertSee('23-67240@g.batstate-u.edu.ph', false)
        // everything else states its hole instead of drawing one
        ->assertSee('value="—"', false)
        // the posted plate still wins over any floor
        ->assertSee('value="MIN-001"', false);
});

test('the manage account profile view draws the same complete form', function () {
    $admin = Admin::create([
        'name'     => 'Test Admin',
        'email'    => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($admin, 'admin');

    // An APPROVED renewal that never carried an identity block: the profile
    // view reads it as the account's record and used to show the hole.
    $user = User::factory()->create([
        'name'    => 'Ana Maria Reyes',
        'email'   => '23-55555@g.batstate-u.edu.ph',
        'sr_code' => '23-55555',
    ]);
    Vehicle::create([
        'user_id'        => $user->id,
        'plate_number'   => 'PRF-555',
        'vehicle_type'   => 'Car',
        'model'          => 'Vios',
        'color'          => 'Red',
        'status'         => 'approved',
        'sticker_number' => 'S26-555',
        'valid_until'    => now()->addYear()->toDateString(),
    ]);
    RegistrationRequest::create([
        'user_id'   => $user->id,
        'type'      => 'renewal',
        'status'    => 'approved',
        'documents' => [],
        'form_data' => [
            'plate_number'          => 'PRF-555',
            'full_address_street'   => '789 Sampaguita St',
            'full_address_province' => 'Batangas',
            'full_address_city'     => 'Batangas City',
            'postal_code'           => '4200',
        ],
    ]);

    $this->get(route('admin.manage_accounts.show', $user))
        ->assertOk()
        ->assertSee('value="Ana"', false)
        ->assertSee('value="Reyes"', false)
        ->assertSee('23-55555@g.batstate-u.edu.ph', false)
        // the address the renewal DID post is intact — and the contact it
        // never posted states its hole
        ->assertSee('value="789 Sampaguita St"', false)
        ->assertSee('value="—"', false);
});

test('the printed application is still a whole PDF', function () {
    $admin = Admin::create([
        'name'     => 'Test Admin',
        'email'    => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($admin, 'admin');

    $user = User::factory()->create([
        'name'    => 'Teresa Magtapat',
        'email'   => '23-44444@g.batstate-u.edu.ph',
        'sr_code' => '23-44444',
    ]);
    $req = RegistrationRequest::create([
        'user_id'   => $user->id,
        'type'      => 'renewal',
        'status'    => 'pending',
        'documents' => [],
        'form_data' => ['plate_number' => 'PRN-444'],
    ]);

    $this->get(route('admin.verify_detail.print', $req->id))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});
