<?php

// ============================================================
// TEST: CODING DAY AT THE BOOTH.
//
// The booth did not check the coding day at all. The Pi kiosk a hundred
// metres away refused a coding vehicle, and a guard at the booth waved the same
// sticker straight through — both reading the same CodingDay map, one of them
// just never asking. Number coding exists to keep traffic off the national road
// at rush hour, so the booth agreeing is the whole point of it existing.
//
// These hold both gates to the same answer, because the day they disagree is
// the day the rule is not being applied.
// ============================================================

use App\Helpers\CodingDay;
use App\Helpers\DeniedScan;
use App\Models\DeniedEntry;
use App\Models\EntryLog;
use App\Models\EntryRecord;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Crypt;

beforeEach(function () {
    // A Monday. CodingDay bans stickers ending 0 and 9 on a Monday.
    Carbon\Carbon::setTestNow('2026-10-12 09:00:00');
});

afterEach(function () {
    Carbon\Carbon::setTestNow();
});

/** A student and a vehicle whose sticker ends in the given digit. */
function studentWithStickerEnding(string $srCode, int $lastDigit): array
{
    $user = User::factory()->create([
        'sr_code' => $srCode,
        'expiration_date' => now()->addYear(),
    ]);

    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-' . str_pad((string) $lastDigit, 3, '0', STR_PAD_LEFT),
        'valid_until' => now()->addYear(),
    ]);

    return [$user, $vehicle];
}

function scanAtBooth($test, User $user, Vehicle $vehicle)
{
    $guard = \App\Models\Guard::factory()->create();
    $test->actingAs($guard, 'guard');

    $qr = Crypt::encryptString($user->sr_code . '|' . $vehicle->sticker_number);

    return $test->postJson(route('guard.scan_qr.post'), ['qr_code' => $qr]);
}

function scanAtKiosk($test, User $user, Vehicle $vehicle)
{
    $guard = \App\Models\Guard::factory()->create();
    $test->actingAs($guard, 'guard');

    $qr = Crypt::encryptString($user->sr_code . '|' . $vehicle->sticker_number);

    return $test->postJson('/api/verify-qr?token=' . config('app.yolo_api_token'), ['qr_code' => $qr]);
}

test('the booth refuses a vehicle that is coding today', function () {
    [$user, $vehicle] = studentWithStickerEnding('23-60001', 0);

    expect(CodingDay::forSticker($vehicle->sticker_number))->toBe(now()->format('l'));

    scanAtBooth($this, $user, $vehicle)
        ->assertOk()
        ->assertJsonPath('status', 'DENIED');

    // Not merely refused on screen: nothing was written as an entry, because
    // the vehicle did not come in.
    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(0);
    expect(EntryLog::where('sr_code', $user->sr_code)->count())->toBe(0);
});

test('the refusal is written down as a coding day', function () {
    [$user, $vehicle] = studentWithStickerEnding('23-60002', 9);

    scanAtBooth($this, $user, $vehicle)->assertOk();

    expect(DeniedEntry::where('sr_code', $user->sr_code)->first()?->flag_reason)
        ->toBe('Coding day');
});

test('the booth and the kiosk agree on the same sticker', function () {
    [$userA, $vehicleA] = studentWithStickerEnding('23-60003', 0);
    [$userB, $vehicleB] = studentWithStickerEnding('23-60004', 0);

    $atBooth = scanAtBooth($this, $userA, $vehicleA)->json('status');
    $atKiosk = scanAtKiosk($this, $userB, $vehicleB)->json('status');

    // The whole bug, in one assertion: one gate said yes while the other said
    // no about the same vehicle on the same day.
    expect($atBooth)->toBe('DENIED');
    expect($atKiosk)->toBe('DENIED');
});

test('the booth still lets through a sticker that is not coded today', function () {
    // A guard who refuses everything stops being trusted, so the other half
    // matters as much: only the banned digits are turned away.
    $bannedToday = ['Monday' => [0, 9], 'Tuesday' => [7, 8], 'Wednesday' => [5, 6],
        'Thursday' => [3, 4], 'Friday' => [1, 2]][now()->format('l')] ?? [];

    $allowed = collect(range(0, 9))->diff($bannedToday)->first();

    [$user, $vehicle] = studentWithStickerEnding('23-60005', $allowed);

    scanAtBooth($this, $user, $vehicle)
        ->assertOk()
        ->assertJsonPath('status', 'GRANTED');

    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(1);
});

test('an expired sticker is still reported as the sticker, not as coding', function () {
    // Two things wrong at once. Which one the guard is told about is the
    // difference between renewing a sticker and chasing a phantom coding day.
    $user = User::factory()->create([
        'sr_code' => '23-60006',
        'expiration_date' => now()->addYear(),
    ]);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-000',      // coded on a Monday
        'valid_until' => now()->subDays(2),  // and lapsed
    ]);

    scanAtBooth($this, $user, $vehicle)->assertOk();

    expect(DeniedEntry::where('sr_code', $user->sr_code)->first()?->flag_reason)
        ->toBe('Expired sticker');
});

test('the booth checks the coding day before it writes any entry', function () {
    // Order matters: a check placed after the insert would leave a refused
    // vehicle recorded as having entered, and the daily counts would be wrong
    // in a way nothing would show.
    [$user, $vehicle] = studentWithStickerEnding('23-60007', 0);

    scanAtBooth($this, $user, $vehicle);

    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(0);
    expect(EntryLog::where('sr_code', $user->sr_code)->count())->toBe(0);
    expect(DeniedEntry::where('sr_code', $user->sr_code)->count())->toBe(1);
});
