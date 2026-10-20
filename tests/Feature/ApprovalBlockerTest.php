<?php

use App\Models\Admin;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Hash;

// TEST: WHY AN APPROVAL CANNOT PROCEED — AND WHY THE ADMIN IS TOLD.
//
// A request can be refused: a plate somebody else already holds, a student
// already carrying the two vehicles the system allows, the same person
// registering again. The refusal used to arrive only AFTER the press, on a
// page that looked untouched — which is how "the button does not work"
// started.
//
// So the reason is asked one step earlier (ApprovalBlocker, one rule the
// approve action and the verify screens share) and the screen opens with
// the dialog already up.

beforeEach(function () {
    $this->admin = Admin::create([
        'name'     => 'Test Admin',
        'email'    => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($this->admin, 'admin');
});

test('a request whose plate is already registered opens with the reason in a dialog', function () {
    $owner = User::factory()->create(['name' => 'Ana Cruz', 'sr_code' => '23-11111']);
    Vehicle::factory()->create([
        'user_id'      => $owner->id,
        'plate_number' => 'DUP-001',
    ]);

    $req = RegistrationRequest::create([
        'user_id' => null,
        'type'    => 'registration',
        'status'  => 'pending',
        'form_data' => [
            'sr_code'        => '23-22222',
            'first_name'     => 'Ben',
            'last_name'      => 'Dela Cruz',
            'gsuite_account' => 'ben.dela@g.batstate-u.edu.ph',
            'plate_number'   => 'DUP-001',
            'vehicle_type'   => 'Car',
        ],
    ]);

    $page = $this->get(route('admin.verify_detail', $req->id))->assertOk();

    // The dialog is already up, and it says WHO holds the plate.
    $page->assertSee('id="approveRefusalModal"', false);
    $page->assertSee('class="modal-overlay active"', false);
    $page->assertSee('already registered to Ana Cruz', false);
});

test('the verify list names who already holds a duplicated plate', function () {
    $owner = User::factory()->create(['name' => 'Ana Cruz', 'sr_code' => '23-11111']);
    Vehicle::factory()->create([
        'user_id'      => $owner->id,
        'plate_number' => 'DUP-002',
    ]);

    RegistrationRequest::create([
        'user_id' => null,
        'type'    => 'registration',
        'status'  => 'pending',
        'form_data' => [
            'sr_code'        => '23-33333',
            'first_name'     => 'Ben',
            'last_name'      => 'Dela Cruz',
            'gsuite_account' => 'ben.dela@g.batstate-u.edu.ph',
            'plate_number'   => 'DUP-002',
            'vehicle_type'   => 'Car',
        ],
    ]);

    $page = $this->get(route('admin.verify_document'))->assertOk();
    $page->assertSee('is already registered to Ana Cruz', false);
});

test('a request that cannot be approved opens with the reason, and one that can opens clean', function () {
    $user = User::factory()->create(['sr_code' => '23-44444']);
    Vehicle::factory()->count(2)->create(['user_id' => $user->id]);

    $blocked = RegistrationRequest::create([
        'user_id' => $user->id,
        'type'    => 'registration',
        'status'  => 'pending',
        'form_data' => [
            'sr_code'        => '23-44444',
            'first_name'     => 'Ana',
            'last_name'      => 'Reyes',
            'gsuite_account' => 'ana.reyes@g.batstate-u.edu.ph',
            'plate_number'   => 'NEW-003',
            'vehicle_type'   => 'Car',
        ],
    ]);

    $this->get(route('admin.verify_detail', $blocked->id))
        ->assertOk()
        ->assertSee('id="approveRefusalModal"', false)
        ->assertSee('already has 2 registered vehicles', false);

    // A request that CAN be approved opens with no dialog at all.
    $ok = RegistrationRequest::create([
        'user_id' => null,
        'type'    => 'registration',
        'status'  => 'pending',
        'form_data' => [
            'sr_code'        => '23-55555',
            'first_name'     => 'Cia',
            'last_name'      => 'Lim',
            'gsuite_account' => 'cia.lim@g.batstate-u.edu.ph',
            'plate_number'   => 'OK-001',
            'vehicle_type'   => 'Car',
        ],
    ]);

    $this->get(route('admin.verify_detail', $ok->id))
        ->assertOk()
        ->assertDontSee('id="approveRefusalModal"', false);
});

test('an already processed request opens with no dialog', function () {
    $req = RegistrationRequest::create([
        'user_id' => null,
        'type'    => 'registration',
        'status'  => 'approved',
        'form_data' => [
            'sr_code'        => '23-66666',
            'first_name'     => 'Dan',
            'last_name'      => 'Reyes',
            'gsuite_account' => 'dan.reyes@g.batstate-u.edu.ph',
            'plate_number'   => 'OK-002',
            'vehicle_type'   => 'Car',
        ],
    ]);

    $this->get(route('admin.verify_detail', $req->id))
        ->assertOk()
        ->assertDontSee('id="approveRefusalModal"', false);
});
