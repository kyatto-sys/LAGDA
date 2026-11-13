<?php

use App\Models\RegistrationRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// TEST: ONE CLICK, ONE APPLICATION.
//
// A student who clicked Submit seven times used to file seven applications,
// and the admin found seven identical rows for one person. The second
// filing now REPLACES the first, so the panel shows one application.
//
// The other half of the same complaint: a file of the wrong type was only
// caught by the server, and the form came back EMPTY — the student had to
// choose every file again. The type is now known per slot, and the size
// is not the server's business any more.

beforeEach(function () {
    Storage::fake('public');
});

test('filing the same registration again keeps ONE application in the panel', function () {
    $filing = fn () => $this->post(route('vehicle.register.post'), [
        'sr_code'        => '23-68462',
        'first_name'     => 'Maylan',
        'last_name'      => 'Ely Macasa',
        'gsuite_account' => '23-68462@g.batstate-u.edu.ph',
        'contact_number' => '09171234567',
        'plate_number'   => 'D540LV',
        'vehicle_color'  => 'Black',
        'vehicle_model'  => 'Ebike',
        'vehicle_type'   => 'E-Bike',
        'certify'        => 'on',
    ]);

    $filing();
    $filing();
    $filing();

    expect(RegistrationRequest::where('type', 'registration')->count())->toBe(1);
    expect(RegistrationRequest::first()->form_data['plate_number'])->toBe('D540LV');
});

test('a second filing refreshes the first instead of piling up', function () {
    $this->post(route('vehicle.register.post'), [
        'sr_code'        => '23-68462',
        'first_name'     => 'Maylan',
        'last_name'      => 'Ely Macasa',
        'gsuite_account' => '23-68462@g.batstate-u.edu.ph',
        'contact_number' => '09171234567',
        'plate_number'   => 'D540LV',
        'vehicle_color'  => 'Black',
        'vehicle_model'  => 'Ebike',
        'vehicle_type'   => 'E-Bike',
        'certify'        => 'on',
    ]);

    // The student goes back and files again with a different colour.
    $this->post(route('vehicle.register.post'), [
        'sr_code'        => '23-68462',
        'first_name'     => 'Maylan',
        'last_name'      => 'Ely Macasa',
        'gsuite_account' => '23-68462@g.batstate-u.edu.ph',
        'contact_number' => '09171234567',
        'plate_number'   => 'D540LV',
        'vehicle_color'  => 'White',
        'vehicle_model'  => 'Ebike',
        'vehicle_type'   => 'E-Bike',
        'certify'        => 'on',
    ]);

    expect(RegistrationRequest::count())->toBe(1);
    // The newest answer is the one on file.
    expect(RegistrationRequest::first()->form_data['vehicle_color'])->toBe('White');
});

test('a renewal filed twice for the same vehicle is one renewal', function () {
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

    $filing = fn () => $this->actingAs($user)->post(route('vehicle.renewal.post'), [
        'first_name'     => 'Juan',
        'last_name'      => 'Cruz',
        'contact_number' => '09171234567',
        'full_address_street'   => '123 Taft Ave',
        'full_address_province' => 'Batangas',
        'full_address_city'     => 'Batangas City',
        'postal_code'           => '4200',
        'plate_number'   => 'REN-1234',
        'vehicle_color'  => 'White',
        'vehicle_model'  => 'Corolla',
        'vehicle_type'   => 'Car',
        'vehicle_official_receipt' => UploadedFile::fake()->create('or.pdf', 100, 'application/pdf'),
        'certify'        => 'on',
    ]);

    $filing();
    $filing();

    expect(RegistrationRequest::where('type', 'renewal')->count())->toBe(1);
});

test('a pile of identical filings from earlier days collapses into one', function () {
    // Seven applications from one student, filed over and over before the
    // rule existed. The next filing leaves the panel ONE row — the pile
    // goes with it, because they are all the same application.
    for ($i = 0; $i < 7; $i++) {
        RegistrationRequest::create([
            'user_id'   => null,
            'type'      => 'registration',
            'status'    => 'pending',
            'documents' => [],
            'form_data' => ['sr_code' => '23-68462', 'plate_number' => 'D540LV'],
        ]);
    }

    expect(RegistrationRequest::count())->toBe(7);

    $this->post(route('vehicle.register.post'), [
        'sr_code'        => '23-68462',
        'first_name'     => 'Maylan',
        'last_name'      => 'Ely Macasa',
        'gsuite_account' => '23-68462@g.batstate-u.edu.ph',
        'contact_number' => '09171234567',
        'plate_number'   => 'D540LV',
        'vehicle_color'  => 'Black',
        'vehicle_model'  => 'Ebike',
        'vehicle_type'   => 'E-Bike',
        'certify'        => 'on',
    ])->assertSessionHas('success');

    expect(RegistrationRequest::where('type', 'registration')->count())->toBe(1);
});

test('a file of any type is accepted during upload', function () {
    // The system accepts any uploaded file during registration. Corrupted or
    // mismatched files are accepted at upload time; viewing them later is a
    // separate concern handled on the admin verify page.
    $this->post(route('vehicle.register.post'), [
        'sr_code'        => '23-68462',
        'first_name'     => 'Maylan',
        'last_name'      => 'Ely Macasa',
        'gsuite_account' => '23-68462@g.batstate-u.edu.ph',
        'contact_number' => '09171234567',
        'plate_number'   => 'D540LV',
        'vehicle_color'  => 'Black',
        'vehicle_model'  => 'Ebike',
        'vehicle_type'   => 'E-Bike',
        'vehicle_official_receipt' => UploadedFile::fake()->create('or.png', 100, 'image/png'),
        'certify'        => 'on',
    ])->assertSessionHasNoErrors();

    expect(RegistrationRequest::count())->toBe(1);
});

test('a document of any size is accepted', function () {
    // The size is not the server's business: a 6 MB scan of a receipt is a
    // receipt, and refusing it only sends the student to a photocopy.
    $this->post(route('vehicle.register.post'), [
        'sr_code'        => '23-68462',
        'first_name'     => 'Maylan',
        'last_name'      => 'Ely Macasa',
        'gsuite_account' => '23-68462@g.batstate-u.edu.ph',
        'contact_number' => '09171234567',
        'plate_number'   => 'D540LV',
        'vehicle_color'  => 'Black',
        'vehicle_model'  => 'Ebike',
        'vehicle_type'   => 'Car',
        'vehicle_official_receipt' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf'),
        'certify'        => 'on',
    ])->assertSessionHasNoErrors();

    expect(RegistrationRequest::count())->toBe(1);
});
