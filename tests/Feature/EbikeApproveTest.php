<?php

use App\Mail\RenewalMail;
use App\Models\Admin;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

// TEST: THE APPROVE BUTTON THAT LOOKED BROKEN.
//
// The refusal was real and the silence was the bug. Approving a third
// vehicle for a student who already has two was refused with "This student
// already has 2 registered vehicles. Cannot approve more." — but the verify
// screens rendered only session('success'), never session('error'), so the
// page came back looking exactly as it had before the click: a button that
// did not press.
//
// And the refusal itself was wrong for an e-bike. An e-bike carries no plate
// (it is stored as null), so the approval could never find the account's own
// e-bike: the application looked like a third, brand-new vehicle and the
// two-vehicle cap refused it — including an e-bike RENEWAL, whose sticker was
// then never re-issued.

beforeEach(function () {
    Mail::fake();

    $this->admin = Admin::create([
        'name'     => 'Test Admin',
        'email'    => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($this->admin, 'admin');
});

test('a refused approval is TOLD to the admin on the verify screen', function () {
    $user = User::factory()->create([
        'sr_code' => '23-30000',
        'email'   => '23-30000@g.batstate-u.edu.ph',
    ]);
    Vehicle::factory()->create([
        'user_id'      => $user->id,
        'plate_number' => 'CAP-001',
        'vehicle_type' => 'Car',
    ]);
    Vehicle::factory()->create([
        'user_id'      => $user->id,
        'plate_number' => 'CAP-002',
        'vehicle_type' => 'Motorcycle',
    ]);

    $req = RegistrationRequest::create([
        'user_id' => null,
        'type'    => 'registration',
        'status'  => 'pending',
        'form_data' => [
            'sr_code'        => '23-30000',
            'first_name'     => 'Ana',
            'last_name'      => 'Cruz',
            'gsuite_account' => '23-30000@g.batstate-u.edu.ph',
            'plate_number'   => 'NEW-003',
            'vehicle_type'   => 'Car',
        ],
    ]);

    // The refusal comes back as a flashed error...
    $this->post(route('admin.approve', $req->id))
        ->assertSessionHas('error');

    // ...and BOTH verify screens TELL it — in the panel's own dialog,
    // rendered open on arrival, with a way out. Before, they rendered
    // only session('success') — so the page came back looking untouched.
    $this->get(route('admin.verify_document'))
        ->assertOk()
        ->assertSee('id="approveRefusalModal"', false)
        ->assertSee('class="modal-overlay active"', false)
        ->assertSee('closeApproveRefusal', false)
        ->assertSee('already has 2 registered vehicles');

    $this->withSession(['error' => 'This student already has 2 registered vehicles. Cannot approve more.'])
        ->get(route('admin.verify_detail', $req->id))
        ->assertOk()
        ->assertSee('id="approveRefusalModal"', false)
        ->assertSee('class="modal-overlay active"', false)
        ->assertSee('already has 2 registered vehicles');
});

test('an e-bike renewal for a student who already has two vehicles is approved, not refused', function () {
    $user = User::factory()->create([
        'sr_code' => '23-64458',
        'email'   => '23-64458@g.batstate-u.edu.ph',
    ]);
    Vehicle::factory()->create([
        'user_id'      => $user->id,
        'plate_number' => 'CAR-001',
        'vehicle_type' => 'Car',
    ]);
    // The account's own e-bike: no plate (null), and its sticker has lapsed.
    $ebike = Vehicle::factory()->create([
        'user_id'      => $user->id,
        'plate_number' => null,
        'vehicle_type' => 'E-Bike',
        'model'        => 'Click',
        'color'        => 'Black',
        'valid_until'  => now()->subDays(2)->toDateString(),
    ]);
    $oldSticker = $ebike->sticker_number;

    // The renewal the student filed for their e-bike: plate N/A, as the form
    // fills it.
    $req = RegistrationRequest::create([
        'user_id' => $user->id,
        'type'    => 'renewal',
        'status'  => 'pending',
        'form_data' => [
            'sr_code'       => '23-64458',
            'first_name'    => 'Ana',
            'last_name'     => 'Cruz',
            'plate_number'  => 'N/A',
            'vehicle_type'  => 'E-Bike',
            'vehicle_model' => 'Click',
            'vehicle_color' => 'Black',
        ],
    ]);

    $this->post(route('admin.approve', $req->id))
        ->assertRedirect(route('admin.manage_accounts'))
        ->assertSessionHas('success');

    // The e-bike on file was renewed — the SAME vehicle, not a third one.
    $ebike->refresh();
    expect($req->fresh()->status)->toBe('approved');
    expect($ebike->valid_until->isFuture())->toBeTrue();
    expect($ebike->sticker_number)->not->toBe($oldSticker);
    expect($user->vehicles()->count())->toBe(2);

    // And the student is told.
    Mail::assertSent(RenewalMail::class);
});
