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

    // A Saturday. CodingDay bans weekdays by the sticker's last digit — 9 is
    // a Monday sticker — so the real clock denied every grant below when the
    // suite ran on a Monday. The file's own coding-day test overrides this
    // with the Monday it needs.
    \Carbon\Carbon::setTestNow('2026-10-17 09:00:00');
});

afterEach(function () {
    // The coding-day test pins the clock to a Monday — put it back so the
    // rest of the file runs on the real date.
    \Carbon\Carbon::setTestNow();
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

test('a plain text sticker number is accepted — that is what the manual box types', function () {
    $response = $this->post('/guard/scan-qr', ['qr_code' => $this->vehicle->sticker_number]);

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

test('a plain text sr_code|sticker_number pipe is rejected (the manual box takes a bare sticker)', function () {
    $response = $this->post('/guard/scan-qr', ['qr_code' => $this->user->sr_code . '|' . $this->vehicle->sticker_number]);

    $response->assertSessionHas('error');
    $this->assertDatabaseCount('entry_records', 0);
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
    // Pinned to a Monday so this reads the same whatever day the suite
    // runs. Number coding is Monday to Friday — on a weekend run there
    // is nothing to deny at all, and the old "pick today's sticker"
    // version of this test was checking a Tuesday sticker against a
    // Saturday, which the booth rightly waves through. CodingDay bans
    // endings 0 and 9 on a Monday (same fixed day GuardCodingDayTest
    // pins to).
    \Carbon\Carbon::setTestNow('2026-10-12 09:00:00');

    $sticker = 'S26-000';   // ending 0 -> Monday's coding day
    $this->vehicle->update(['sticker_number' => $sticker]);
    $qr = Crypt::encryptString($this->user->sr_code . '|' . $sticker);

    $response = $this->post('/guard/scan-qr', ['qr_code' => $qr]);

    $response->assertSessionHas('error');
    $this->assertDatabaseCount('entry_records', 0);
});
