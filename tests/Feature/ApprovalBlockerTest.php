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

    // Tests never open SMTP sockets — verdicts come from GsuiteMailbox::fake()
    // only, and the override is cleared here so no map leaks between tests.
    // The ZeroBounce config is reset too, so no file above this one leaves
    // a key behind that would push the approvals into real HTTP calls.
    \App\Services\GsuiteMailbox::fake(null);
    config(['services.zerobounce.key' => null]);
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

// THE G-SUITE RULE: an account only comes into existence if its inbox
// would. The mail server's own word is the verdict (see GsuiteMailbox);
// here the newest rule of the blocker is exercised in all three shapes.

test('an approval whose gsuite mailbox does not exist is refused and creates nothing', function () {
    \App\Services\GsuiteMailbox::fake([
        'jeric.bahala@g.batstate-u.edu.ph' => false,
    ]);

    $req = RegistrationRequest::create([
        'user_id' => null,
        'type'    => 'registration',
        'status'  => 'pending',
        'form_data' => [
            'sr_code'        => '27-00090',
            'first_name'     => 'Jeric',
            'last_name'      => 'Bahala',
            'gsuite_account' => 'jeric.bahala@g.batstate-u.edu.ph',
            'plate_number'   => 'NOD-909',
            'vehicle_type'   => 'Car',
        ],
    ]);

    // The verify screen is honest before the press...
    $this->get(route('admin.verify_detail', $req->id))
        ->assertOk()
        ->assertSee('id="approveRefusalModal"', false)
        ->assertSee('is not a real mailbox', false);

    // ...and the press itself answers the same words and creates NOTHING.
    $this->post(route('admin.approve', $req->id))->assertSessionHas('error');

    expect($req->fresh()->status)->toBe('pending');
    expect(User::where('email', 'jeric.bahala@g.batstate-u.edu.ph')->exists())->toBeFalse();
    expect(User::where('sr_code', '27-00090')->exists())->toBeFalse();
    expect(Vehicle::where('plate_number', 'NOD-909')->exists())->toBeFalse();
});

test('an approval whose gsuite mailbox is real creates the account', function () {
    \App\Services\GsuiteMailbox::fake([
        'real.inbox@g.batstate-u.edu.ph' => true,
    ]);

    $req = RegistrationRequest::create([
        'user_id' => null,
        'type'    => 'registration',
        'status'  => 'pending',
        'form_data' => [
            'sr_code'        => '27-00091',
            'first_name'     => 'Real',
            'last_name'      => 'Student',
            'gsuite_account' => 'real.inbox@g.batstate-u.edu.ph',
            'plate_number'   => 'REA-091',
            'vehicle_type'   => 'Car',
        ],
    ]);

    $this->get(route('admin.verify_detail', $req->id))
        ->assertOk()
        ->assertDontSee('id="approveRefusalModal"', false);

    $this->post(route('admin.approve', $req->id))->assertSessionHas('success');

    expect($req->fresh()->status)->toBe('approved');
    expect(User::where('email', 'real.inbox@g.batstate-u.edu.ph')->exists())->toBeTrue();
});

test('the gsuite verdict is unknown — the approval proceeds', function () {
    // A dead network, a grey-list or any answer that is not plainly
    // "this mailbox does not exist" must NOT block a student.
    \App\Services\GsuiteMailbox::fake([
        'maybe.inbox@g.batstate-u.edu.ph' => null,
    ]);

    $req = RegistrationRequest::create([
        'user_id' => null,
        'type'    => 'registration',
        'status'  => 'pending',
        'form_data' => [
            'sr_code'        => '27-00092',
            'first_name'     => 'Maybe',
            'last_name'      => 'Student',
            'gsuite_account' => 'maybe.inbox@g.batstate-u.edu.ph',
            'plate_number'   => 'MAY-092',
            'vehicle_type'   => 'Car',
        ],
    ]);

    $this->get(route('admin.verify_detail', $req->id))
        ->assertOk()
        ->assertDontSee('id="approveRefusalModal"', false);

    $this->post(route('admin.approve', $req->id))->assertSessionHas('success');

    expect($req->fresh()->status)->toBe('approved');
    expect(User::where('email', 'maybe.inbox@g.batstate-u.edu.ph')->exists())->toBeTrue();
});

test('addresses outside the university gsuite domain are never probed', function () {
    // The placeholder fallback and personal inboxes must not be guessed
    // at: no verdict, no refusal.
    \App\Services\GsuiteMailbox::fake([
        'anything@g.batstate-u.edu.ph' => false, // even a poisoned map
    ]);

    $req = RegistrationRequest::create([
        'user_id' => null,
        'type'    => 'registration',
        'status'  => 'pending',
        'form_data' => [
            'sr_code'        => '27-00093',
            'first_name'     => 'Other',
            'last_name'      => 'Domain',
            'gsuite_account' => 'other.student@gmail.com',
            'plate_number'   => 'OTH-093',
            'vehicle_type'   => 'Car',
        ],
    ]);

    $this->get(route('admin.verify_detail', $req->id))
        ->assertOk()
        ->assertDontSee('id="approveRefusalModal"', false);
});

// THE LIST WARNS EARLY: the Pending Requests table marks a filing whose
// G-Suite email cannot receive mail, before the admin even opens it —
// the same rule the detail screen and the approve action enforce.

test('the pending list names filings whose gsuite mailbox does not exist', function () {
    \App\Services\GsuiteMailbox::fake([
        'dead.inbox@g.batstate-u.edu.ph' => false,
    ]);

    RegistrationRequest::create([
        'user_id' => null,
        'type'    => 'registration',
        'status'  => 'pending',
        'form_data' => [
            'sr_code'        => '27-00094',
            'first_name'     => 'Dead',
            'last_name'      => 'Inbox',
            'gsuite_account' => 'dead.inbox@g.batstate-u.edu.ph',
            'plate_number'   => 'DIB-094',
            'vehicle_type'   => 'Car',
        ],
    ]);

    $this->get(route('admin.verify_document'))
        ->assertOk()
        ->assertSee('Email does not exist', false);
});

test('a real mailbox earns no warning on the list', function () {
    \App\Services\GsuiteMailbox::fake([
        'live.inbox@g.batstate-u.edu.ph' => true,
    ]);

    RegistrationRequest::create([
        'user_id' => null,
        'type'    => 'registration',
        'status'  => 'pending',
        'form_data' => [
            'sr_code'        => '27-00095',
            'first_name'     => 'Live',
            'last_name'      => 'Inbox',
            'gsuite_account' => 'live.inbox@g.batstate-u.edu.ph',
            'plate_number'   => 'LIV-095',
            'vehicle_type'   => 'Car',
        ],
    ]);

    $this->get(route('admin.verify_document'))
        ->assertOk()
        ->assertDontSee('Email does not exist', false);
});

test('a filing by an account that already exists earns no mailbox warning', function () {
    // The approval would only UPDATE this student's account, never
    // create one — so a fake-looking email stays unmarked here. (Existing
    // data is never blocked.)
    $user = User::factory()->create([
        'sr_code' => '23-77777',
        'email'   => 'legacy.fake@g.batstate-u.edu.ph',
    ]);

    \App\Services\GsuiteMailbox::fake([
        'legacy.fake@g.batstate-u.edu.ph' => false,
    ]);

    RegistrationRequest::create([
        'user_id' => null,
        'type'    => 'registration',
        'status'  => 'pending',
        'form_data' => [
            'sr_code'        => '23-77777',
            'first_name'     => 'Legacy',
            'last_name'      => 'Owner',
            'gsuite_account' => 'legacy.fake@g.batstate-u.edu.ph',
            'plate_number'   => 'LEG-777',
            'vehicle_type'   => 'Car',
        ],
    ]);

    $this->get(route('admin.verify_document'))
        ->assertOk()
        ->assertDontSee('Email does not exist', false);
});
