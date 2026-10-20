<?php

use App\Models\RegistrationRequest;
use App\Models\User;
use App\Models\Vehicle;

// TEST: A CONTACT NUMBER IS ELEVEN DIGITS — ALWAYS.
//
// The rule used to be 'string|max:11', which only said "no more than
// eleven": a five-digit number passed and was stored as the student's
// phone, and the admin's verify screen showed it as if it were one. The
// form has always asked for eleven (maxlength, pattern); the server now
// means it too.

function registrationWithContact(array $overrides = []): array
{
    return array_merge([
        'sr_code'        => '23-11234',
        'first_name'     => 'Maria',
        'last_name'      => 'Santos',
        'gsuite_account' => 'maria.santos@test.com',
        'contact_number' => '09171234567',
        'plate_number'   => 'XYZ-8899',
        'vehicle_color'  => 'Black',
        'vehicle_model'  => 'Mirage',
        'vehicle_type'   => 'Car',
        'certify'        => 'on',
    ], $overrides);
}

test('a contact number that is not exactly 11 digits is refused', function (string $number) {
    $this->post(route('vehicle.register.post'), registrationWithContact(['contact_number' => $number]))
        ->assertSessionHasErrors('contact_number');

    expect(RegistrationRequest::count())->toBe(0);
})->with([
    'nine digits'   => '091712345',
    'ten digits'    => '0917123456',
    'twelve digits' => '091712345678',
    'letters'       => '0917ABCDEFG',
    'formatted'     => '0917-123-4567',
    'empty'         => '',
]);

test('a contact number of exactly 11 digits is accepted', function () {
    $this->post(route('vehicle.register.post'), registrationWithContact(['contact_number' => '09171234567']))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect(RegistrationRequest::count())->toBe(1);
});

test('the guardian contact number is held to the same 11 digits', function () {
    $this->post(route('vehicle.register.post'), registrationWithContact([
        'guardian_name'    => 'Ana Reyes',
        'guardian_contact' => '0917123',           // seven digits
    ]))->assertSessionHasErrors('guardian_contact');

    expect(RegistrationRequest::count())->toBe(0);
});

test('the renewal keeps an eleven digit contact number and refuses a short one', function () {
    $user = User::factory()->create(['sr_code' => '23-77889']);
    Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'REN-1234']);
    RegistrationRequest::create([
        'user_id'   => $user->id,
        'type'      => 'registration',
        'status'    => 'approved',
        'documents' => [],
        'form_data' => [
            'first_name' => 'Juan', 'last_name' => 'Cruz',
            'contact_number' => '09171234567',
            'full_address_street' => '123 Taft Ave',
            'full_address_province' => 'Batangas',
            'full_address_city' => 'Batangas City',
            'postal_code' => '4200',
        ],
    ]);

    $this->actingAs($user);

    // The renewal form's contact field is a carry-over, so it posts nothing
    // of its own — but a contact number that DOES come in is still held to
    // eleven digits.
    $this->post(route('vehicle.renewal.post'), [
        'first_name'     => 'Juan',
        'last_name'      => 'Cruz',
        'contact_number' => '0917123',
        'full_address_street'   => '123 Taft Ave',
        'full_address_province' => 'Batangas',
        'full_address_city'     => 'Batangas City',
        'postal_code'           => '4200',
        'plate_number'   => 'REN-1234',
        'vehicle_color'  => 'White',
        'vehicle_model'  => 'Corolla',
        'vehicle_type'   => 'Car',
        'certify'        => 'on',
    ])->assertSessionHasErrors('contact_number');
});

test('the renewal form shows the vehicle information in one clean row', function () {
    $user = User::factory()->create(['sr_code' => '23-55511']);
    Vehicle::factory()->create([
        'user_id'      => $user->id,
        'plate_number' => 'ILY143',
        'vehicle_type' => 'Motorcycle',
        'color'        => 'Brown',
        'model'        => 'Yamaha',
    ]);

    $html = $this->actingAs($user)->get('/vehiclerenewal')->assertOk()->getContent();

    // A stray ">" used to sit right after the plate field: as a text node
    // inside the flex row it became a third column, pushed the colour onto
    // the next line and printed a lone ">" beside the plate.
    expect($html)->not->toContain('</div>>');

    // The plate and the colour now sit side by side in ONE row.
    expect(preg_match(
        '/<div class="row row-2">\s*<div class="float-field plate-field">.*?<\/div>\s*<div class="float-field">.*?vehicle_color/s',
        $html
    ))->toBe(1);
});
