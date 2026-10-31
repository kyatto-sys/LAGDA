<?php

// ============================================================
// TEST: STUDENT FLOW — the student's entire flow.
// Tests: submitting a registration (new student, no
// account), sending an existing student to the login page,
// submitting a renewal, and submitting an additional vehicle.
// ============================================================

use App\Models\User;
use App\Models\Vehicle;
use App\Models\RegistrationRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('student can submit a vehicle registration request', function () {
    $response = $this->post(route('vehicle.register.post'), [
        'sr_code'        => '23-11234',
        'first_name'     => 'Maria',
        'middle_name'    => 'Dela',
        'last_name'      => 'Santos',
        'gsuite_account' => 'maria.santos@test.com',
        'contact_number' => '09171234567',
        'plate_number'   => 'XYZ-8899',
        'vehicle_color'  => 'Black',
        'vehicle_model'  => 'Mirage',
        'vehicle_type'   => 'Car',
        'certify'        => 'on',
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('success');

    $req = RegistrationRequest::first();
    expect($req)->not->toBeNull();
    expect($req->type)->toBe('registration');
    expect($req->status)->toBe('pending');
    expect($req->form_data['sr_code'])->toBe('23-11234');
    expect($req->form_data['plate_number'])->toBe('XYZ-8899');
});

test('register vehicle sends an existing student to the login page', function () {
    $user = User::factory()->create(['sr_code' => '23-44556']);
    Vehicle::factory()->count(2)->create(['user_id' => $user->id]);

    $response = $this->post(route('vehicle.register.post'), [
        'sr_code'        => '23-44556',
        'first_name'     => 'X',
        'last_name'      => 'Y',
        'gsuite_account' => 'x@test.com',
        'contact_number' => '09171234567',
        'plate_number'   => 'AAA-0001',
        'vehicle_color'  => 'Red',
        'vehicle_model'  => 'Sedan',
        'vehicle_type'   => 'Car',
        'certify'        => 'on',
    ]);

    // Register Vehicle is for new students only — an existing account is
    // told to log in and ask for the extra vehicle from there.
    $response->assertRedirect(route('login'));
    $response->assertSessionHas('notice');
    expect(RegistrationRequest::count())->toBe(0);
});

test('student renewal request submits with sr_code injected', function () {
    $user = User::factory()->create(['sr_code' => '23-77889']);
    $this->actingAs($user);

    $response = $this->post(route('vehicle.renewal.post'), [
        'first_name'     => 'Juan',
        'last_name'      => 'Cruz',
        'contact_number' => '09171234567',
        // The address is the block a renewal lets the student rewrite.
        'full_address_street'   => '123 Taft Ave',
        'full_address_province' => 'Batangas',
        'full_address_city'     => 'Batangas City',
        'postal_code'           => '4200',
        'plate_number'   => 'REN-1234',
        'vehicle_color'  => 'White',
        'vehicle_model'  => 'Corolla',
        'vehicle_type'   => 'Car',
        // ...and the renewed OR is the one document it asks for anew.
        'vehicle_official_receipt' => UploadedFile::fake()->create('or.pdf', 100, 'application/pdf'),
        'certify'        => 'on',
    ]);

    $response->assertRedirect(route('dashboard'));
    $response->assertSessionHas('success');

    $req = RegistrationRequest::first();
    expect($req)->not->toBeNull();
    expect($req->type)->toBe('renewal');
    expect($req->status)->toBe('pending');
    expect($req->user_id)->toBe($user->id);
    expect($req->form_data['sr_code'])->toBe('23-77889');
});

test('additional vehicle request blocked when user has 2 vehicles', function () {
    $user = User::factory()->create(['sr_code' => '23-33445']);
    Vehicle::factory()->count(2)->create(['user_id' => $user->id]);
    $this->actingAs($user);

    $response = $this->post(route('vehicle.additional.post'), [
        'plate_number'  => 'ADD-5555',
        'vehicle_color' => 'Blue',
        'vehicle_model' => 'Jazz',
        'vehicle_type'  => 'Car',
        'vehicle_official_receipt' => UploadedFile::fake()->create('or.pdf', 100),
        'vehicle_certificate_registration' => UploadedFile::fake()->create('cr.pdf', 100),
        'vehicle_drivers_license' => UploadedFile::fake()->image('dl.jpg'),
    ]);

    $response->assertRedirect(route('vehicle.show'));
    $response->assertSessionHas('error');
    expect(RegistrationRequest::count())->toBe(0);
});

test('additional vehicle request submits when user has 1 vehicle', function () {
    $user = User::factory()->create(['sr_code' => '23-66778']);
    Vehicle::factory()->create(['user_id' => $user->id]);

    RegistrationRequest::create([
        'user_id' => $user->id,
        'type' => 'registration',
        'status' => 'approved',
        'form_data' => [
            'sr_code' => '23-66778',
            'gsuite_account' => 'user@test.com',
            'first_name' => 'Anna',
            'last_name' => 'Reyes',
            'contact_number' => '09171234567',
        ],
    ]);

    $this->actingAs($user);

    $response = $this->post(route('vehicle.additional.post'), [
        'plate_number'  => 'ADD-7777',
        'vehicle_color' => 'Green',
        'vehicle_model' => 'Fortuner',
        'vehicle_type'  => 'SUV',
        'own_vehicle'   => 'on',
        'certify'       => 'on',
        'vehicle_official_receipt' => UploadedFile::fake()->create('or.pdf', 100),
        'vehicle_certificate_registration' => UploadedFile::fake()->create('cr.pdf', 100),
        'vehicle_drivers_license' => UploadedFile::fake()->image('dl.jpg'),
    ]);

    $response->assertRedirect(route('dashboard'));
    $response->assertSessionHas('success');

    $req = RegistrationRequest::where('type', 'additional_vehicle')->first();
    expect($req)->not->toBeNull();
    expect($req->user_id)->toBe($user->id);
    expect($req->form_data['plate_number'])->toBe('ADD-7777');
});

test('the additional vehicle form shows the middle name the account carries', function () {
    $user = User::factory()->create([
        'sr_code' => '23-51515',
        'name'    => 'Maria Dela Santos',
    ]);
    Vehicle::factory()->create(['user_id' => $user->id]);

    // The original filing never wrote a middle name down.
    RegistrationRequest::create([
        'user_id'   => $user->id,
        'type'      => 'registration',
        'status'    => 'approved',
        'form_data' => [
            'sr_code'      => '23-51515',
            'gsuite_account' => 'maria@test.com',
            'first_name'   => 'Maria',
            'last_name'    => 'Santos',
        ],
    ]);

    $this->actingAs($user);

    // The read-only personal block draws the middle name from the account.
    $this->get(route('vehicle.additional'))
        ->assertOk()
        ->assertSee('value="Dela"', false);

    // And the filing itself keeps it too.
    $this->post(route('vehicle.additional.post'), [
        'plate_number'  => 'MID-4242',
        'vehicle_color' => 'Blue',
        'vehicle_model' => 'Vios',
        'vehicle_type'  => 'Car',
        'own_vehicle'   => 'on',
        'certify'       => 'on',
        'vehicle_official_receipt' => UploadedFile::fake()->create('or.pdf', 100),
        'vehicle_certificate_registration' => UploadedFile::fake()->create('cr.pdf', 100),
        'vehicle_drivers_license' => UploadedFile::fake()->image('dl.jpg'),
    ])->assertRedirect(route('dashboard'));

    $req = RegistrationRequest::where('type', 'additional_vehicle')->first();
    expect($req->form_data['middle_name'])->toBe('Dela');
    expect($req->form_data['first_name'])->toBe('Maria');
    expect($req->form_data['last_name'])->toBe('Santos');
});

test('the additional vehicle form lets the student change the contact number and address', function () {
    $user = User::factory()->create(['sr_code' => '23-61616']);
    Vehicle::factory()->create(['user_id' => $user->id]);

    RegistrationRequest::create([
        'user_id'   => $user->id,
        'type'      => 'registration',
        'status'    => 'approved',
        'form_data' => [
            'sr_code'      => '23-61616',
            'first_name'   => 'Jose',
            'last_name'    => 'Reyes',
            'contact_number' => '09181234567',
            'full_address_street' => 'Old St',
            'full_address_province' => 'Batangas',
            'full_address_city' => 'Batangas City',
            'postal_code' => '4200',
        ],
    ]);

    $this->actingAs($user);

    // Arrives prefilled and open for typing — not locked like the names.
    $html = $this->get(route('vehicle.additional'))->assertOk()->getContent();
    preg_match('/<input[^>]*name="contact_number"[^>]*>/', $html, $contact);
    preg_match('/<input[^>]*name="full_address_street"[^>]*>/', $html, $street);
    expect($contact[0] ?? '')->toContain('value="09181234567"')->not->toContain('readonly');
    expect($street[0] ?? '')->toContain('value="Old St"')->not->toContain('readonly');

    // Whatever is typed is what the filing keeps.
    $this->post(route('vehicle.additional.post'), [
        'contact_number'   => '09170008888',
        'full_address_street' => '789 New St',
        'full_address_province' => 'Laguna',
        'full_address_city' => 'Santa Rosa',
        'postal_code'      => '4026',
        'plate_number'  => 'CHG-1212',
        'vehicle_color' => 'Silver',
        'vehicle_model' => 'City',
        'vehicle_type'  => 'Car',
        'own_vehicle'   => 'on',
        'certify'       => 'on',
        'vehicle_official_receipt' => UploadedFile::fake()->create('or.pdf', 100),
        'vehicle_certificate_registration' => UploadedFile::fake()->create('cr.pdf', 100),
        'vehicle_drivers_license' => UploadedFile::fake()->image('dl.jpg'),
    ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));

    $req = RegistrationRequest::where('type', 'additional_vehicle')->first();
    expect($req->form_data['contact_number'])->toBe('09170008888');
    expect($req->form_data['full_address_street'])->toBe('789 New St');
    expect($req->form_data['full_address_city'])->toBe('Santa Rosa');
    expect($req->form_data['postal_code'])->toBe('4026');
});

test('registration requires the certification checkbox', function () {
    $response = $this->post(route('vehicle.register.post'), [
        'sr_code'        => '23-99991',
        'first_name'     => 'No',
        'last_name'      => 'Certify',
        'gsuite_account' => 'no.certify@test.com',
        'contact_number' => '09171234567',
        'plate_number'   => 'NOC-0001',
        'vehicle_color'  => 'Red',
        'vehicle_model'  => 'Sedan',
        'vehicle_type'   => 'Car',
    ]);

    $response->assertSessionHasErrors('certify');
    expect(RegistrationRequest::count())->toBe(0);
});

test('student can view generate-qr page and QR is generated', function () {
    $user = User::factory()->create(['sr_code' => '23-99887']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'qr_code' => null,
    ]);
    $this->actingAs($user);

    $response = $this->get(route('qr.generate'));
    $response->assertStatus(200);

    expect($vehicle->fresh()->qr_code)->not->toBeNull();
    expect($vehicle->fresh()->qr_code)->toContain('<?xml');
});

test('QR is not regenerated when the sticker number is unchanged', function () {
    $user = User::factory()->create(['sr_code' => '23-99888']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-001',
        'qr_code' => 'old-qr-svg',
        'qr_sticker_number' => 'S26-001',
        // A payload is what marks the code as already settled. Only a
        // vehicle that has one can be left alone — see the backfill below.
        'qr_payload' => 'stored-payload',
    ]);
    $this->actingAs($user);

    $response = $this->get(route('qr.generate'));
    $response->assertStatus(200);

    expect($vehicle->fresh()->qr_code)->toBe('old-qr-svg');
    expect($vehicle->fresh()->qr_sticker_number)->toBe('S26-001');
});

test('a vehicle without a payload is given one, and never churns again', function () {
    $user = User::factory()->create(['sr_code' => '23-99887']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-001',
        'qr_code' => 'old-qr-svg',
        'qr_sticker_number' => 'S26-001',
        'qr_payload' => null,
    ]);
    $this->actingAs($user);

    $this->get(route('qr.generate'))->assertStatus(200);
    $first = $vehicle->fresh();
    expect($first->qr_payload)->not->toBeNull();

    // A second visit must NOT touch it: the payload is what the panel and
    // the printed card both draw from, so it has to stay put.
    $this->get(route('qr.generate'))->assertStatus(200);
    $second = $vehicle->fresh();

    expect($second->qr_payload)->toBe($first->qr_payload);
    expect($second->qr_code)->toBe($first->qr_code);
});

test('the printed card is byte-for-byte the same on every render', function () {
    $user = User::factory()->create(['sr_code' => '23-99886']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-001',
        'qr_payload' => 'the-one-and-only-payload',
    ]);
    $this->actingAs($user);

    $service = new \App\Services\StudentQrCardImage();
    $build = fn () => $service->build('23-99886', $user->name, 'S26-001', $vehicle->qr_payload);

    $first = $build();
    $second = $build();

    // Encrypting fresh each time gave a different code every draw, which is
    // why the card never matched the sticker on the vehicle.
    expect($second)->toBe($first);
});

test('QR is regenerated when the sticker number changed', function () {
    $user = User::factory()->create(['sr_code' => '23-99889']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-200',
        'qr_code' => 'old-qr-svg',
        'qr_sticker_number' => 'S26-100',
    ]);
    $this->actingAs($user);

    $response = $this->get(route('qr.generate'));
    $response->assertStatus(200);

    $fresh = $vehicle->fresh();
    expect($fresh->qr_code)->not->toBe('old-qr-svg');
    expect($fresh->qr_code)->toContain('<?xml');
    expect($fresh->qr_sticker_number)->toBe('S26-200');
});

test('student cannot download another students QR', function () {
    $owner = User::factory()->create(['sr_code' => '23-11223']);
    $other = User::factory()->create(['sr_code' => '23-44557']);
    $vehicle = Vehicle::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($other);
    $response = $this->get(route('vehicle.qr.png', $vehicle));
    $response->assertStatus(403);
});
