<?php

// ============================================================
// TEST: API QR LOOKUP — the /api/verify-qr for the Pi kiosk.
// Tests the verification of different QR codes:
// - student QR (sr_code|sticker) -> GRANTED (has sr_code + sticker)
// - guest QR -> GRANTED (type: guest)
// - profile-JSON QR -> GRANTED (new format, has student details)
// - deactivated/expired/unknown -> DENIED
// ============================================================

use App\Helpers\CodingDay;
use App\Models\EntryLog;
use App\Models\GuestSlot;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Crypt;

// Helper: pick a sticker whose CODING DAY is not today, so these tests
// pass no matter which day of the week the suite runs on (sticker endings
// 0/9=Mon, 7/8=Tue, 5/6=Wed, 3/4=Thu, 1/2=Fri are denied on their day).
function codingSafeSticker(string $prefix): string
{
    return collect(range(0, 9))
        ->map(fn ($d) => $prefix . $d)
        ->first(fn ($s) => CodingDay::forSticker($s) !== now()->format('l'));
}

it('api verify-qr returns sr_code for granted student', function () {
    $sticker = codingSafeSticker('S26-10');
    $user = User::factory()->create([
        'sr_code'    => '23-11111',
        'name'       => 'Juan Dela Cruz',
        'is_active'  => true,
    ]);
    $user->vehicles()->create([
        'vehicle_type'   => 'Car',
        'sticker_number' => $sticker,
        'plate_number'   => 'XYZ 100',
        'status'         => 'approved',
        'valid_until'    => now()->addYear(),
    ]);

    $payload = Crypt::encryptString('23-11111|' . $sticker);

    $response = $this->postJson('/api/verify-qr', [
        'qr_code' => $payload,
    ], ['Authorization' => 'Bearer ' . config('app.yolo_api_token')]);

    $response->assertOk()
        ->assertJsonPath('status', 'GRANTED')
        ->assertJsonPath('sr_code', '23-11111')
        ->assertJsonPath('sticker_number', $sticker);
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

it('api verify-qr guest scan leaves a GUEST entry log for YOLO matching', function () {
    GuestSlot::create([
        'slot_code'  => 'GUEST-002',
        'guest_name' => 'Yvaine Limo 2',
        'status'     => 'OCCUPIED',
    ]);

    $payload = Crypt::encryptString('guest|GUEST-002');

    $this->postJson('/api/verify-qr', [
        'qr_code' => $payload,
    ], ['Authorization' => 'Bearer ' . config('app.yolo_api_token')])->assertOk();

    $log = EntryLog::where('sr_code', 'GUEST')->first();
    expect($log)->not->toBeNull();
    expect($log->source)->toBe('api');
    expect($log->consumed_at)->toBeNull();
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
    $sticker = codingSafeSticker('S26-30');
    $user = User::factory()->create([
        'sr_code'   => '23-33333',
        'name'      => 'Maria Santos',
        'is_active' => true,
    ]);
    $user->vehicles()->create([
        'vehicle_type'   => 'Motorcycle',
        'sticker_number' => $sticker,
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
