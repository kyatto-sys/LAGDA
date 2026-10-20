<?php

use App\Mail\CredentialsMail;
use App\Mail\RenewalMail;
use App\Models\Admin;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

// TEST: RENEWAL NOTICE — approving a renewal must TELL the student it
// happened. The other approval mails are gated on a NEW Vehicle row
// ($isNewVehicle in approve()), which a renewal never creates — its
// vehicle is already on file — and a renewal record used to carry no
// gsuite_account at all, so even a looser gate would have found no
// address. Both holes are pinned here: the notice has its own branch,
// addressed to the account's email as the floor, while an expired
// vehicle changes nothing.

beforeEach(function () {
    Mail::fake();

    $this->admin = Admin::create([
        'name'     => 'Test Admin',
        'email'    => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($this->admin, 'admin');
});

test('approving a renewal emails the student that the vehicle is renewed, even though it had expired', function () {
    $user = User::factory()->create([
        'email'   => '23-45678@g.batstate-u.edu.ph',
        'sr_code' => '23-45678',
    ]);
    $vehicle = Vehicle::create([
        'user_id'        => $user->id,
        'plate_number'   => 'REX-101',
        'vehicle_type'   => 'Car',
        'model'          => 'Vios',
        'color'          => 'Red',
        'status'         => 'approved',
        'sticker_number' => 'S25-007',
        'valid_until'    => now()->subDays(3)->toDateString(),   // already expired
    ]);

    // Exactly the record storeRenewal writes: identity carried over with
    // no gsuite_account among it — the shape that used to go dark.
    $req = RegistrationRequest::create([
        'user_id'   => $user->id,
        'type'      => 'renewal',
        'status'    => 'pending',
        'documents' => [],
        'form_data' => [
            'sr_code'               => '23-45678',
            'first_name'            => 'Ana',
            'last_name'             => 'Cruz',
            'full_address_street'   => '123 Katig Street',
            'full_address_province' => 'Batangas',
            'full_address_city'     => 'Batangas City',
            'postal_code'           => '4200',
            'plate_number'          => 'REX-101',
            'vehicle_color'         => 'Red',
            'vehicle_model'         => 'Vios',
            'vehicle_type'          => 'Car',
        ],
    ]);

    $this->post(route('admin.approve', $req->id))
        ->assertRedirect(route('admin.manage_accounts'))
        ->assertSessionHas('success');

    // Addressed to the ACCOUNT — the record itself has no gsuite_account,
    // and the account's email is the same GSuite.
    Mail::assertSent(RenewalMail::class, fn (RenewalMail $mail) => $mail->hasTo('23-45678@g.batstate-u.edu.ph'));

    // A renewal is not a new account — credentials stay out of it.
    Mail::assertNotSent(CredentialsMail::class);

    $vehicle->refresh();
    expect($req->fresh()->status)->toBe('approved');
    expect($vehicle->valid_until->isFuture())->toBeTrue();   // a fresh year beyond the old expiry

    // The admin's success line says what happened and where the notice went.
    expect(session('success'))->toContain('Renewal approved');
    expect(session('success'))->toContain('23-45678@g.batstate-u.edu.ph');
});
