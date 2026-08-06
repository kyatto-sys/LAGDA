<?php

// ============================================================
// TEST: API QR LOOKUP — ang /api/verify-qr para sa Pi kiosk.
// Sumusubok sa pag-verify ng iba't ibang QR:
// - student QR (sr_code|sticker) -> GRANTED (may sr_code + sticker)
// - guest QR -> GRANTED (type: guest)
// - profile-JSON QR -> GRANTED (bagong format, may student details)
// - deactivated/expired/unknown -> DENIED
// ============================================================

use App\Models\GuestSlot;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Crypt;

it('api verify-qr returns sr_code for granted student', function () {
    $user = User::factory()->create([
        'sr_code'    => '23-11111',
        'name'       => 'Juan Dela Cruz',
        'is_active'  => true,
    ]);
    $user->vehicles()->create([
        'vehicle_type'   => 'Car',
        'sticker_number' => 'S26-100',
        'plate_number'   => 'XYZ 100',
        'status'         => 'approved',
        'valid_until'    => now()->addYear(),
    ]);

    $payload = Crypt::encryptString('23-11111|S26-100');

    $response = $this->postJson('/api/verify-qr', [
        'qr_code' => $payload,
    ], ['Authorization' => 'Bearer ' . config('app.yolo_api_token')]);

    $response->assertOk()
        ->assertJsonPath('status', 'GRANTED')
        ->assertJsonPath('sr_code', '23-11111')
        ->assertJsonPath('sticker_number', 'S26-100');
});

it('api verify-qr grants guest with type guest', function () {
    GuestSlot::create([
        'slot_code'  => 'GUEST-001',
        'guest_name' => 'Yvaine Limo',
        'status'     => 'OCCUPIED',
    ]);

    $payload = Crypt::encryptString('guest|GUEST-001');

    $response = $this->postJson('/api/verify-qr', [
        'qr_code' => $payload,
    ], ['Authorization' => 'Bearer ' . config('app.yolo_api_token')]);

    $response->assertOk()
        ->assertJsonPath('status', 'GRANTED')
        ->assertJsonPath('type', 'guest')
        ->assertJsonPath('full_name', 'Yvaine Limo');
});

it('api verify-qr denies deactivated account', function () {
    $user = User::factory()->create([
        'sr_code'   => '23-22222',
        'is_active' => false,
    ]);
    $user->vehicles()->create([
        'vehicle_type'   => 'Car',
        'sticker_number' => 'S26-200',
        'plate_number'   => 'XYZ 200',
        'status'         => 'approved',
        'valid_until'    => now()->addYear(),
    ]);

    $payload = Crypt::encryptString('23-22222|S26-200');

    $response = $this->postJson('/api/verify-qr', [
        'qr_code' => $payload,
    ], ['Authorization' => 'Bearer ' . config('app.yolo_api_token')]);

    $response->assertOk()
        ->assertJsonPath('status', 'DENIED')
        ->assertJsonPath('reason', 'ACCOUNT_DEACTIVATED');
});

it('api verify-qr handles profile-json QR format', function () {
    $user = User::factory()->create([
        'sr_code'   => '23-33333',
        'name'      => 'Maria Santos',
        'is_active' => true,
    ]);
    $user->vehicles()->create([
        'vehicle_type'   => 'Motorcycle',
        'sticker_number' => 'S26-300',
        'plate_number'   => 'XYZ 300',
        'status'         => 'approved',
        'valid_until'    => now()->addYear(),
    ]);

    $payload = Crypt::encryptString(json_encode(['sr_code' => '23-33333']));

    $response = $this->postJson('/api/verify-qr', [
        'qr_code' => $payload,
    ], ['Authorization' => 'Bearer ' . config('app.yolo_api_token')]);

    $response->assertOk()
        ->assertJsonPath('status', 'GRANTED')
        ->assertJsonPath('sr_code', '23-33333')
        ->assertJsonPath('last_name', 'SANTOS')
        ->assertJsonPath('first_name_mi', 'Maria');
});

it('api verify-qr profile-json denies deactivated account', function () {
    $user = User::factory()->create([
        'sr_code'   => '23-44444',
        'is_active' => false,
    ]);
    $user->vehicles()->create([
        'vehicle_type'   => 'Car',
        'sticker_number' => 'S26-400',
        'plate_number'   => 'XYZ 400',
        'status'         => 'approved',
        'valid_until'    => now()->addYear(),
    ]);

    $payload = Crypt::encryptString(json_encode(['sr_code' => '23-44444']));

    $response = $this->postJson('/api/verify-qr', [
        'qr_code' => $payload,
    ], ['Authorization' => 'Bearer ' . config('app.yolo_api_token')]);

    $response->assertOk()
        ->assertJsonPath('status', 'DENIED')
        ->assertJsonPath('reason', 'ACCOUNT_DEACTIVATED');
});
