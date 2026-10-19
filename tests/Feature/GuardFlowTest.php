<?php

// ============================================================
// TEST: GUARD FLOW — tests the guard's entire flow:
// login (correct and incorrect), route protection, and the SCANS:
// - scanning an encrypted student QR (sr_code|sticker) -> creates an entry log
// - scanning a guest QR (guest|code) -> creates a guest record
// - scanning a deactivated/expired QR -> entry denied
// ============================================================

use App\Models\Guard;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\GuestSlot;
use App\Models\GuestRecord;
use App\Models\EntryRecord;
use App\Models\EntryLog;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    // A Saturday. CodingDay bans weekdays by the sticker's last digit (0 and
    // 9 are Monday — and these grant tests scan S26-010 and S26-999), so the
    // real clock turned every one of them DENIED the moment Monday arrived.
    // The suite must answer the same whichever day it is run.
    \Carbon\Carbon::setTestNow('2026-10-17 09:00:00');
});

afterEach(function () {
    \Carbon\Carbon::setTestNow();
});

test('guard can login via guard login page', function () {
    $guard = Guard::factory()->create([
        'email' => 'guard@lagda.com',
        'password' => Hash::make('password'),
    ]);

    $response = $this->post(route('guard.login.post'), [
        'email' => $guard->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('guard.records'));
    $this->assertAuthenticatedAs($guard, 'guard');
});

test('guard cannot login with wrong password', function () {
    $guard = Guard::factory()->create(['email' => 'guard@lagda.com']);

    $this->post(route('guard.login.post'), [
        'email' => $guard->email,
        'password' => 'wrongpass',
    ])->assertSessionHasErrors('email');
});

test('guard protected routes require guard auth', function () {
    $this->get(route('guard.records'))->assertRedirect(route('guard.login'));
});

test('guard manual scan via encrypted student QR logs entry', function () {
    $user = User::factory()->create(['sr_code' => '23-61617', 'name' => 'Pedro Santos', 'department' => 'CICS']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-010',
        'valid_until' => now()->addYear(),
    ]);
    $guard = Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $qr = Crypt::encryptString($user->sr_code . '|' . $vehicle->sticker_number);

    $response = $this->post(route('guard.scan_qr.post'), ['qr_code' => $qr]);

    $response->assertRedirect();
    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(1);
    expect(EntryLog::where('sr_code', $user->sr_code)->count())->toBe(1);
    expect(EntryRecord::first()->sticker_no)->toBe('S26-010');
});

test('guard guest QR scan logs a guest record', function () {
    $slot = GuestSlot::create([
        'slot_code' => 'GUEST-001',
        'guest_name' => 'Guest Visitor',
        'status' => 'OCCUPIED',
        'qr_code' => 'fake-qr',
    ]);
    $guard = Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $qr = Crypt::encryptString('guest|GUEST-001');

    $this->post(route('guard.scan_qr.post'), ['qr_code' => $qr])
        ->assertRedirect();

    expect(GuestRecord::where('full_name', 'Guest Visitor')->count())->toBe(1);
});

test('guard guest QR scan leaves a GUEST entry log for YOLO matching', function () {
    $slot = GuestSlot::create([
        'slot_code' => 'GUEST-002',
        'guest_name' => 'Guest Visitor 2',
        'status' => 'OCCUPIED',
        'qr_code' => 'fake-qr',
    ]);
    $guard = Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $qr = Crypt::encryptString('guest|GUEST-002');

    $this->post(route('guard.scan_qr.post'), ['qr_code' => $qr])
        ->assertRedirect();

    $log = EntryLog::where('sr_code', 'GUEST')->first();
    expect($log)->not->toBeNull();
    expect($log->source)->toBe('qr');
    expect($log->consumed_at)->toBeNull();
});

test('guard scan of unknown QR shows error', function () {
    $guard = Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $this->from('/guard/scan-qr')
        ->post(route('guard.scan_qr.post'), ['qr_code' => 'not-a-real-code'])
        ->assertRedirect('/guard/scan-qr')
        ->assertSessionHas('error');
});

test('guard scanner XHR student scan returns GRANTED card JSON without redirect', function () {
    $user = User::factory()->create(['sr_code' => '23-81818', 'name' => 'Juan Dela Cruz', 'department' => 'CICS']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-030',
        'valid_until' => now()->addYear(),
    ]);
    $guard = Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $qr = Crypt::encryptString($user->sr_code . '|' . $vehicle->sticker_number);

    $response = $this->postJson(route('guard.scan_qr.post'), ['qr_code' => $qr]);

    $response->assertOk()
        ->assertJsonPath('status', 'GRANTED')
        ->assertJsonPath('type', 'student')
        ->assertJsonPath('sticker_number', 'S26-030')
        ->assertJsonPath('last_name', 'CRUZ')
        ->assertJsonPath('dept', 'CICS');
    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(1);
});

test('guard scanner XHR guest scan returns guest card JSON without redirect', function () {
    GuestSlot::create([
        'slot_code' => 'GUEST-003',
        'guest_name' => 'Guest Kiosk',
        'status' => 'OCCUPIED',
        'qr_code' => 'fake-qr',
    ]);
    $guard = Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $qr = Crypt::encryptString('guest|GUEST-003');

    $this->postJson(route('guard.scan_qr.post'), ['qr_code' => $qr])
        ->assertOk()
        ->assertJsonPath('status', 'GRANTED')
        ->assertJsonPath('type', 'guest')
        ->assertJsonPath('slot_code', 'GUEST-003');

    expect(GuestRecord::where('full_name', 'Guest Kiosk')->count())->toBe(1);
});

test('guard scanner XHR denied scan returns DENIED JSON', function () {
    $guard = Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $this->postJson(route('guard.scan_qr.post'), ['qr_code' => 'not-a-real-code'])
        ->assertOk()
        ->assertJsonPath('status', 'DENIED');
});

test('the manual box reads a raw sticker number the way the scanner reads a QR', function () {
    $user = User::factory()->create(['sr_code' => '23-62626', 'name' => 'Liza Reyes', 'department' => 'CICS']);
    Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-077',
        'valid_until' => now()->addYear(),
    ]);
    $guard = Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    // What the guard types into "Enter Sticker Number" carries no
    // encryption to open — it is matched as-is against the sticker
    // column, and then runs every check a scanned QR runs.
    $this->postJson(route('guard.scan_qr.post'), ['qr_code' => 'S26-077'])
        ->assertOk()
        ->assertJsonPath('status', 'GRANTED')
        ->assertJsonPath('type', 'student')
        ->assertJsonPath('sticker_number', 'S26-077');

    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(1);
    expect(EntryLog::where('sr_code', $user->sr_code)->count())->toBe(1);
});

test('a typed sticker that names nobody is still denied', function () {
    $guard = Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $this->postJson(route('guard.scan_qr.post'), ['qr_code' => 'S26-999'])
        ->assertOk()
        ->assertJsonPath('status', 'DENIED')
        ->assertJsonPath('message', 'No vehicle found for that QR code or sticker number.');
});
test('guard scan flags a rapid re-entry', function () {
    $user = User::factory()->create(['sr_code' => '23-72727', 'name' => 'Liza Soberano']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-020',
        'valid_until' => now()->addYear(),
    ]);
    $guard = Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $qr = Crypt::encryptString($user->sr_code . '|' . $vehicle->sticker_number);

    $this->post(route('guard.scan_qr.post'), ['qr_code' => $qr]);
    $this->post(route('guard.scan_qr.post'), ['qr_code' => $qr]);

    $records = EntryRecord::where('sr_code', $user->sr_code)->get();
    expect($records->count())->toBe(2);
    expect(EntryLog::where('sr_code', $user->sr_code)->where('is_flagged', true)->count())->toBe(1);
});
