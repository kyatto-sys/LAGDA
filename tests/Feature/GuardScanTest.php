<?php

// ============================================================
// TEST: GUARD SCAN — the detailed tests of scanning.
// It creates a student + vehicle (S26-999, valid) in beforeEach,
// then tests different scanning scenarios:
// valid QR, profile-JSON QR, expired sticker, invalid/unknown QR, etc.
// ============================================================

use App\Models\Guard;
use App\Models\Vehicle;
use App\Models\User;
use App\Models\EntryRecord;
use App\Models\EntryLog;
use Illuminate\Support\Facades\Crypt;

beforeEach(function () {
    $this->guard = Guard::factory()->create();
    $this->actingAs($this->guard, 'guard');

    $this->user = User::factory()->create([
        'is_active' => true,
        'expiration_date' => now()->addYear(),
    ]);

    $this->vehicle = Vehicle::factory()->create([
        'user_id' => $this->user->id,
        'sticker_number' => 'S26-999',
        'valid_until' => now()->addYear(),
        'status' => 'approved',
    ]);
});

test('guard can scan a valid encrypted sr_code|sticker_number QR', function () {
    $qr = Crypt::encryptString($this->user->sr_code . '|' . $this->vehicle->sticker_number);

    $response = $this->post('/guard/scan-qr', ['qr_code' => $qr]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('entry_records', [
        'sr_code' => $this->user->sr_code,
        'sticker_no' => $this->vehicle->sticker_number,
    ]);
    $this->assertDatabaseHas('entry_logs', [
        'sr_code' => $this->user->sr_code,
        'source' => 'qr',
    ]);
});

test('guard can scan a plain text sticker number', function () {
    $response = $this->post('/guard/scan-qr', ['qr_code' => $this->vehicle->sticker_number]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('entry_records', [
        'sr_code' => $this->user->sr_code,
        'sticker_no' => $this->vehicle->sticker_number,
    ]);
});

test('guard can scan a plain text sr_code|sticker_number', function () {
    $response = $this->post('/guard/scan-qr', ['qr_code' => $this->user->sr_code . '|' . $this->vehicle->sticker_number]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('entry_records', [
        'sr_code' => $this->user->sr_code,
        'sticker_no' => $this->vehicle->sticker_number,
    ]);
});

test('guard scanning an expired sticker is denied', function () {
    $this->vehicle->update(['valid_until' => now()->subDay()]);
    $qr = Crypt::encryptString($this->user->sr_code . '|' . $this->vehicle->sticker_number);

    $response = $this->post('/guard/scan-qr', ['qr_code' => $qr]);

    $response->assertSessionHas('error');
    $this->assertDatabaseCount('entry_records', 0);
});

test('guard scanning a deactivated account is denied', function () {
    $this->user->update(['is_active' => false]);
    $qr = Crypt::encryptString($this->user->sr_code . '|' . $this->vehicle->sticker_number);

    $response = $this->post('/guard/scan-qr', ['qr_code' => $qr]);

    $response->assertSessionHas('error');
    $this->assertDatabaseCount('entry_records', 0);
});

test('guard scanning an unknown QR returns error', function () {
    $qr = Crypt::encryptString('00-00000|XX-000');

    $response = $this->post('/guard/scan-qr', ['qr_code' => $qr]);

    $response->assertSessionHas('error');
    $this->assertDatabaseCount('entry_records', 0);
});

test('guard scanning on coding day is denied', function () {
    // Determine sticker ending matching today's coding day
    $today = now()->format('l');
    $codingMap = [
        'Monday'    => 'S26-009',
        'Tuesday'   => 'S26-007',
        'Wednesday' => 'S26-005',
        'Thursday'  => 'S26-003',
        'Friday'    => 'S26-001',
    ];
    $sticker = $codingMap[$today] ?? 'S26-007';

    $this->vehicle->update(['sticker_number' => $sticker]);
    $qr = Crypt::encryptString($this->user->sr_code . '|' . $sticker);

    $response = $this->post('/guard/scan-qr', ['qr_code' => $qr]);

    $response->assertSessionHas('error');
    $this->assertDatabaseCount('entry_records', 0);
});
