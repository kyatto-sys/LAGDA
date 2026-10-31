<?php

// ============================================================
// TEST: RENEWAL PREFILL — the renewal is a carry-over, not a
// re-typing. The form arrives filled from the last approved
// registration and the registered vehicle, every field locked
// except the contact number and the address (the two blocks the
// student may rewrite), and the one document it asks for anew is
// the renewed Official Receipt (an E-Bike files nothing).
// ============================================================

use App\Models\RegistrationRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

// Captures the whole <input> tag of one named field, so a test can read
// exactly what the renewal form renders for it. (Named uniquely: Pest
// loads every test file into one process.)
function renewalInputTag(string $html, string $name): string
{
    preg_match('/<input[^>]*name="' . $name . '"[^>]*>/', $html, $matches);

    return $matches[0] ?? '';
}

test('the renewal form carries the old registration and vehicle over, locked, and frees only the contact number and the address', function () {
    $user = User::factory()->create(['sr_code' => '23-55511']);
    Vehicle::factory()->create([
        'user_id'      => $user->id,
        'plate_number' => 'ABC-1234',
        'vehicle_type' => 'Motorcycle',
        'color'        => 'Red',
        'model'        => 'TMX 125',
    ]);
    RegistrationRequest::create([
        'user_id'   => $user->id,
        'type'      => 'registration',
        'status'    => 'approved',
        'documents' => [],
        'form_data' => [
            'first_name' => 'Maria', 'middle_name' => 'L', 'last_name' => 'Santos',
            'contact_number' => '09170001111',
            'full_address_street' => '123 P. Burgos St',
            'full_address_province' => 'BTG',
            'full_address_city' => 'Batangas City',
            'postal_code' => '4200',
            'own_vehicle' => '1',
            'guardian_name' => 'Ana Reyes',
            'guardian_contact' => '09190000000',
            'guardian_address_street' => 'Blk 5 Lot 2',
            'guardian_address_province' => 'BTG',
            'guardian_address_city' => 'Batangas City',
            'guardian_postal_code' => '4200',
        ],
    ]);

    $html = $this->actingAs($user)->get('/vehiclerenewal')->assertOk()->getContent();

    // The guardian arrives filled and locked off the last registration...
    expect(renewalInputTag($html, 'guardian_name'))->toContain('value="Ana Reyes"')->toContain('readonly');
    // ...the vehicle likewise, off the registered vehicle itself...
    expect(renewalInputTag($html, 'plate_number'))->toContain('value="ABC-1234"')->toContain('readonly');
    expect(renewalInputTag($html, 'vehicle_color'))->toContain('value="Red"')->toContain('readonly');
    expect(renewalInputTag($html, 'vehicle_model'))->toContain('value="TMX 125"')->toContain('readonly');
    // ...and the contact number and the address are the two blocks the
    // student may rewrite.
    expect(renewalInputTag($html, 'contact_number'))->toContain('value="09170001111"')->not->toContain('readonly');
    $street = renewalInputTag($html, 'full_address_street');
    expect($street)->toContain('value="123 P. Burgos St"')->not->toContain('readonly');
    expect(renewalInputTag($html, 'postal_code'))->toContain('value="4200"')->not->toContain('readonly');
    // The OR is the one document this renewal asks for.
    expect($html)->toContain('Official Receipt (OR)');
});

test('a renewal will not submit without the address or without the new official receipt', function () {
    $user = User::factory()->create(['sr_code' => '23-55512']);
    Vehicle::factory()->create(['user_id' => $user->id, 'vehicle_type' => 'Motorcycle']);
    $this->actingAs($user);

    // An OR alone is not enough: the address is missing, and with no
    // registration on file the carried-over names cannot cover for it.
    $this->post(route('vehicle.renewal.post'), [
        'vehicle_type' => 'Motorcycle',
        'vehicle_official_receipt' => UploadedFile::fake()->create('or.pdf', 100, 'application/pdf'),
        'certify' => 'on',
    ])->assertSessionHasErrors([
        'first_name', 'last_name', 'contact_number',
        'full_address_street', 'full_address_province', 'full_address_city', 'postal_code',
    ]);

    // The address alone is not enough either: a non-E-Bike must file the OR.
    $this->post(route('vehicle.renewal.post'), [
        'first_name' => 'A', 'last_name' => 'B', 'contact_number' => '09171112222',
        'full_address_street' => '123 St', 'full_address_province' => 'Batangas',
        'full_address_city' => 'Batangas City', 'postal_code' => '4200',
        'vehicle_type' => 'Motorcycle', 'certify' => 'on',
    ])->assertSessionHasErrors('vehicle_official_receipt');
});

test('a submitted renewal carries the old record over and files the new OR', function () {
    $user = User::factory()->create(['sr_code' => '23-55513']);
    Vehicle::factory()->create([
        'user_id' => $user->id, 'plate_number' => 'OLD-001', 'vehicle_type' => 'Motorcycle',
        'color' => 'Blue', 'model' => 'Beat',
    ]);
    RegistrationRequest::create([
        'user_id' => $user->id, 'type' => 'registration', 'status' => 'approved',
        'documents' => [],
        'form_data' => [
            'first_name' => 'Jose', 'middle_name' => 'R', 'last_name' => 'Reyes',
            'contact_number' => '09181234567',
            'own_vehicle' => '1',
            'guardian_name' => 'Ana Reyes', 'guardian_contact' => '09190000000',
            'guardian_address_street' => 'Blk 5 Lot 2', 'guardian_address_province' => 'BTG',
            'guardian_address_city' => 'Batangas City', 'guardian_postal_code' => '4200',
        ],
    ]);
    $this->actingAs($user);

    // Only the address and the new OR are posted — the real form posts
    // nothing else, because everything else arrives locked.
    $this->post(route('vehicle.renewal.post'), [
        'full_address_street' => '789 New St', 'full_address_province' => 'Laguna',
        'full_address_city' => 'Santa Rosa', 'postal_code' => '4026',
        'vehicle_official_receipt' => UploadedFile::fake()->create('or.pdf', 100, 'application/pdf'),
        'certify' => 'on',
    ])->assertRedirect(route('dashboard'));

    $renewal = RegistrationRequest::where('type', 'renewal')->first();
    expect($renewal)->not->toBeNull();
    // The person and guardian come from the last approved registration...
    expect($renewal->form_data['first_name'])->toBe('Jose');
    expect($renewal->form_data['guardian_name'])->toBe('Ana Reyes');
    // ...the vehicle details off the registered vehicle itself...
    expect($renewal->form_data['plate_number'])->toBe('OLD-001');
    expect($renewal->form_data['vehicle_color'])->toBe('Blue');
    expect($renewal->form_data['vehicle_model'])->toBe('Beat');
    // ...and the address is the student's rewrite.
    expect($renewal->form_data['full_address_city'])->toBe('Santa Rosa');
    expect($renewal->form_data['postal_code'])->toBe('4026');
    // Exactly one document was filed: the new OR.
    expect($renewal->documents)->toHaveCount(1);
    expect($renewal->documents[0]['type'])->toBe('vehicle_official_receipt');
});

test('a renewal changes the contact number and the address the student typed', function () {
    $user = User::factory()->create(['sr_code' => '23-55516']);
    Vehicle::factory()->create(['user_id' => $user->id, 'vehicle_type' => 'Motorcycle']);
    RegistrationRequest::create([
        'user_id' => $user->id, 'type' => 'registration', 'status' => 'approved',
        'documents' => [],
        'form_data' => [
            'first_name' => 'Jose', 'last_name' => 'Reyes',
            'contact_number' => '09181234567',
            'full_address_street' => 'Old St', 'full_address_province' => 'Batangas',
            'full_address_city' => 'Batangas City', 'postal_code' => '4200',
        ],
    ]);
    $this->actingAs($user);

    $this->post(route('vehicle.renewal.post'), [
        'contact_number' => '09170009999',
        'full_address_street' => '456 Rizal Ave', 'full_address_province' => 'Laguna',
        'full_address_city' => 'Santa Rosa', 'postal_code' => '4026',
        'vehicle_official_receipt' => UploadedFile::fake()->create('or.pdf', 100, 'application/pdf'),
        'certify' => 'on',
    ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));

    $renewal = RegistrationRequest::where('type', 'renewal')->first();
    expect($renewal->form_data['contact_number'])->toBe('09170009999');
    expect($renewal->form_data['full_address_street'])->toBe('456 Rizal Ave');
    expect($renewal->form_data['postal_code'])->toBe('4026');
});

test('an E-Bike renewal files no official receipt at all', function () {
    $user = User::factory()->create(['sr_code' => '23-55514']);
    Vehicle::factory()->create([
        'user_id' => $user->id, 'plate_number' => 'N/A', 'vehicle_type' => 'E-Bike',
        'color' => 'Green', 'model' => 'City Cat',
    ]);
    RegistrationRequest::create([
        'user_id' => $user->id, 'type' => 'registration', 'status' => 'approved',
        'documents' => [],
        'form_data' => ['first_name' => 'Lia', 'last_name' => 'Cruz', 'contact_number' => '09172223333'],
    ]);
    $this->actingAs($user);

    $this->post(route('vehicle.renewal.post'), [
        'full_address_street' => '456 Rizal Ave', 'full_address_province' => 'Batangas',
        'full_address_city' => 'Lipa City', 'postal_code' => '4217',
        'certify' => 'on',
    ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));
});

test('a pending renewal stands the button down and refuses a second filing', function () {
    $user = User::factory()->create(['sr_code' => '23-55515']);
    Vehicle::factory()->create([
        'user_id' => $user->id, 'plate_number' => 'PEND-01', 'vehicle_type' => 'Motorcycle',
        'valid_until' => now()->addDays(10)->toDateString(), // inside the renewal window
    ]);
    RegistrationRequest::create([
        'user_id' => $user->id, 'type' => 'renewal', 'status' => 'pending',
        'documents' => [], 'form_data' => ['sr_code' => '23-55515'],
    ]);
    $this->actingAs($user);

    // The page no longer offers the form — it says the renewal is already in.
    $html = $this->get('/renewal')->assertOk()->getContent();
    expect($html)->toContain('Renewal Submitted');
    expect($html)->not->toContain('Renew Registration');

    // And the POST refuses a second filing, whatever is posted.
    $this->post(route('vehicle.renewal.post'), [
        'full_address_street' => '1 St', 'full_address_province' => 'Batangas',
        'full_address_city' => 'Lipa', 'postal_code' => '4217',
        'certify' => 'on',
    ])->assertRedirect(route('renewal.create'))
        ->assertSessionHas('error');

    expect(RegistrationRequest::where('type', 'renewal')->count())->toBe(1);
});

test('the submitted state follows the renewed vehicle only — a healthy sibling card keeps its own state', function () {
    $user = User::factory()->create(['sr_code' => '23-55517']);
    Vehicle::factory()->create([
        'user_id' => $user->id, 'plate_number' => 'OLD-001', 'vehicle_type' => 'Motorcycle',
        'valid_until' => now()->subDay()->toDateString(),  // expired — the one renewed
        'created_at' => now()->subMonth(),
    ]);
    Vehicle::factory()->create([
        'user_id' => $user->id, 'plate_number' => 'NEW-002', 'vehicle_type' => 'Car',
        'valid_until' => now()->addYear()->toDateString(), // still good — not part of it
        'created_at' => now(),
    ]);
    RegistrationRequest::create([
        'user_id' => $user->id, 'type' => 'renewal', 'status' => 'pending',
        'documents' => [],
        // Lower-cased on purpose: the match must not care about case.
        'form_data' => ['sr_code' => '23-55517', 'plate_number' => 'old-001'],
    ]);

    $html = $this->actingAs($user)->get('/renewal')->assertOk()->getContent();

    // Exactly ONE card stands down — the vehicle the renewal is about...
    expect(substr_count($html, 'Renewal Submitted'))->toBe(1);
    expect(substr_count($html, 'Your renewal is being checked by the admin'))->toBe(1);

    // ...and the still-valid vehicle keeps its own state, untouched.
    expect(substr_count($html, 'Renewal Not Available Yet'))->toBe(1);
    expect($html)->not->toContain('Renew Registration');
});

test('a rejected renewal reopens the form', function () {
    $user = User::factory()->create(['sr_code' => '23-55516']);
    Vehicle::factory()->create([
        'user_id' => $user->id, 'plate_number' => 'REJ-001', 'vehicle_type' => 'Motorcycle',
        'valid_until' => now()->addDays(10)->toDateString(),
    ]);
    RegistrationRequest::create([
        'user_id' => $user->id, 'type' => 'renewal', 'status' => 'rejected',
        'documents' => [], 'form_data' => ['sr_code' => '23-55516'],
    ]);
    $this->actingAs($user);

    // The button is back: a rejection, unlike a pending filing, reopens it.
    $html = $this->get('/renewal')->assertOk()->getContent();
    expect($html)->toContain('Renew Registration');

    // And a fresh filing goes through and lands pending again.
    $this->post(route('vehicle.renewal.post'), [
        'first_name' => 'A', 'last_name' => 'B', 'contact_number' => '09171112222',
        'full_address_street' => '1 St', 'full_address_province' => 'Batangas',
        'full_address_city' => 'Lipa', 'postal_code' => '4217',
        'vehicle_official_receipt' => UploadedFile::fake()->create('or.pdf', 100, 'application/pdf'),
        'certify' => 'on',
    ])->assertRedirect(route('dashboard'));

    expect(RegistrationRequest::where('type', 'renewal')->where('status', 'pending')->count())->toBe(1);
});
