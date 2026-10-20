<?php

use App\Models\Admin;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

// TEST: THE GSUITE IS ALWAYS ON THE FORM — the renewal record used to be
// written WITHOUT gsuite_account (the renewal page has no input for it,
// unlike storeAdditional which carries it), so the admin's verify page
// showed a blank GSuite under a form that was otherwise complete.
// Three surfaces pin the fix: the record as it is written, the admin's
// screen (which must fill the gap left by records already submitted —
// 23-67240's pending renewal included), and the legacy form's prefill.

test('a renewal record always carries the gsuite account', function () {
    $user = User::factory()->create([
        'email'   => '23-67240@g.batstate-u.edu.ph',
        'sr_code' => '23-67240',
    ]);
    Vehicle::create([
        'user_id'        => $user->id,
        'plate_number'   => 'GSR-672',
        'vehicle_type'   => 'Car',
        'model'          => 'Vios',
        'color'          => 'Blue',
        'status'         => 'approved',
        'sticker_number' => 'S26-100',
        'valid_until'    => now()->addMonths(2)->toDateString(),
    ]);
    // An earlier approved registration that predates the carry-over: no
    // gsuite_account key — the hardest floor there is to still fill from.
    RegistrationRequest::create([
        'user_id'   => $user->id,
        'type'      => 'registration',
        'status'    => 'approved',
        'documents' => [],
        'form_data' => ['sr_code' => '23-67240', 'first_name' => 'Jo', 'last_name' => 'Doe'],
    ]);

    $this->actingAs($user);

    $this->post(route('vehicle.renewal.post'), [
        'sr_code'                  => '23-67240',
        'full_address_street'      => '456 Purok 3',
        'full_address_province'    => 'Batangas',
        'full_address_city'        => 'Batangas City',
        'postal_code'              => '4200',
        'own_vehicle'              => 'on',
        'vehicle_official_receipt' => UploadedFile::fake()->create('or.pdf', 20, 'application/pdf'),
        'certify'                  => '1',
    ])->assertSessionHasNoErrors();

    $stored = RegistrationRequest::where('user_id', $user->id)
        ->where('type', 'renewal')
        ->latest()
        ->first()
        ->form_data;

    expect($stored['gsuite_account'] ?? null)->toBe('23-67240@g.batstate-u.edu.ph');
});

test('the verify page fills the gsuite from the account when the application lacks it', function () {
    $admin = Admin::create([
        'name'     => 'Test Admin',
        'email'    => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($admin, 'admin');

    $user = User::factory()->create([
        'email'   => '23-67240@g.batstate-u.edu.ph',
        'sr_code' => '23-67240',
    ]);
    // A renewal filed BEFORE the carry-over existed — the record has no
    // gsuite_account, exactly like the pending application reported blank.
    $req = RegistrationRequest::create([
        'user_id'   => $user->id,
        'type'      => 'renewal',
        'status'    => 'pending',
        'documents' => [],
        'form_data' => [
            'sr_code'      => '23-67240',
            'first_name'   => 'Jo',
            'last_name'    => 'Doe',
            'plate_number' => 'GSR-672',
        ],
    ]);

    $this->get(route('admin.verify_detail', $req->id))
        ->assertOk()
        ->assertSee('23-67240@g.batstate-u.edu.ph');   // the value the GSuite field now wears
});

test('the legacy renewal form prefills the gsuite from the account', function () {
    $user = User::factory()->create([
        'email'   => '23-67240@g.batstate-u.edu.ph',
        'sr_code' => '23-67240',
    ]);
    Vehicle::create([
        'user_id'        => $user->id,
        'plate_number'   => 'GSR-672',
        'vehicle_type'   => 'Car',
        'model'          => 'Vios',
        'color'          => 'Blue',
        'status'         => 'approved',
        'sticker_number' => 'S26-100',
        'valid_until'    => now()->addMonths(2)->toDateString(),
    ]);
    RegistrationRequest::create([
        'user_id'   => $user->id,
        'type'      => 'registration',
        'status'    => 'approved',
        'documents' => [],
        'form_data' => ['sr_code' => '23-67240', 'first_name' => 'Jo', 'last_name' => 'Doe'],
    ]);

    $this->actingAs($user);

    $this->get(route('vehicle.renewal'))
        ->assertOk()
        ->assertSee('name="gsuite_account"', false)    // named at last — it may post
        ->assertSee('23-67240@g.batstate-u.edu.ph');   // prefilled from the account
});
