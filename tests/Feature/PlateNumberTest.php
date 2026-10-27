<?php

use App\Models\RegistrationRequest;

// TEST: A PLATE NUMBER RUNS AT LEAST SIX CHARACTERS.
//
// The old rule was 'max:50', which only ever said "no more than fifty": a
// half-copied plate like "ABC12" passed and landed on the verify screen as
// if it were a whole one. The form holds the field to 6-7 alphanumerics as
// it is typed (and strips every separator); the server now means the
// minimum too via App\Rules\PlateNumber.
//
// 'N/A' is the one value allowed through — the e-bike files no plate at
// all, and the form writes that word for the student.

function registrationWithPlate(array $overrides = []): array
{
    return array_merge([
        'sr_code'        => '23-22345',
        'first_name'     => 'Juan',
        'last_name'      => 'Cruz',
        'gsuite_account' => 'juan.cruz@test.com',
        'contact_number' => '09171234567',
        'plate_number'   => 'ABC1234',
        'vehicle_color'  => 'Black',
        'vehicle_model'  => 'Mirage',
        'vehicle_type'   => 'Car',
        'certify'        => 'on',
    ], $overrides);
}

test('a plate number shorter than 6 characters is refused', function (string $plate) {
    $this->post(route('vehicle.register.post'), registrationWithPlate(['plate_number' => $plate]))
        ->assertSessionHasErrors('plate_number');

    expect(RegistrationRequest::count())->toBe(0);
})->with([
    'four characters' => 'ABC1',
    'five characters' => 'ABC12',
    'formatted short' => 'AB-12',
    'the n-e word na' => 'NA',      // "N/A" never survives the form's own typing rule, a bare NA is short
    'empty'           => '',
]);

test('a plate number of 6 characters or more is accepted', function () {
    $this->post(route('vehicle.register.post'), registrationWithPlate(['plate_number' => 'ZX6-501']))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect(RegistrationRequest::count())->toBe(1);
});

test('N/A still stands for the e-bike whose plate does not exist', function () {
    $this->post(route('vehicle.register.post'), registrationWithPlate([
        'plate_number' => 'N/A',
        'vehicle_type' => 'E-Bike',
    ]))->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect(RegistrationRequest::count())->toBe(1);
});
