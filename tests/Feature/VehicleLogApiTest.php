<?php

// ============================================================
// TEST: VEHICLE LOG API — the API for the LAGDA-YOLO camera.
// Tests: the YOLO token requirement (401 if missing/wrong),
// the recent-scans (linking a scanned QR to what the camera saw),
// the consuming of a scan (1 scan = 1 vehicle), uploading a
// frame photo, and the vehicle-pass endpoint.
// ============================================================

use App\Models\User;
use App\Models\Vehicle;
use App\Models\EntryLog;
use App\Models\EntryRecord;
use App\Models\CapturedFrame;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->token = config('app.yolo_api_token');
});

test('api requires yolo token', function () {
    $this->getJson('/api/student/recent-scans')->assertStatus(401);
    $this->getJson('/api/student/recent-scans?token=wrong')->assertStatus(401);
});

test('recentScan returns matching un-consumed QR scan', function () {
    $user = User::factory()->create(['sr_code' => '23-12121', 'name' => 'Juan Dela Cruz']);
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);

    EntryLog::create([
        'sr_code' => $user->sr_code,
        'full_name' => $user->name,
        'scanned_at' => now(),
        'source' => 'qr',
    ]);

    $response = $this->getJson('/api/student/recent-scans?plate_number=' . $vehicle->plate_number . '&token=' . $this->token);

    $response->assertOk()
        ->assertJson(['scanned' => true, 'student_id' => $user->sr_code, 'full_name' => $user->name]);
});

test('recentScan consumes the scan so it cannot be reused', function () {
    $user = User::factory()->create(['sr_code' => '23-23232']);
    $log = EntryLog::create([
        'sr_code' => $user->sr_code,
        'full_name' => $user->name,
        'scanned_at' => now(),
        'source' => 'qr',
    ]);

    $this->getJson('/api/student/recent-scans?token=' . $this->token)
        ->assertJson(['scanned' => true]);
    $this->getJson('/api/student/recent-scans?token=' . $this->token)
        ->assertJson(['scanned' => false]);

    expect($log->fresh()->consumed_at)->not->toBeNull();
});

test('recentScan returns false for expired vehicle', function () {
    $user = User::factory()->create(['sr_code' => '23-34343']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'valid_until' => now()->subDay()->toDateString(),
    ]);

    EntryLog::create([
        'sr_code' => $user->sr_code,
        'full_name' => $user->name,
        'scanned_at' => now(),
        'source' => 'qr',
    ]);

    $this->getJson('/api/student/recent-scans?plate_number=' . $vehicle->plate_number . '&token=' . $this->token)
        ->assertJson(['scanned' => false, 'reason' => 'vehicle_expired']);
});

test('recentScan sees Pi kiosk scans (source=api), not just guard-panel (source=qr)', function () {
    $user = User::factory()->create(['sr_code' => '23-12122', 'name' => 'Pi Kiosk User']);

    // A scan made at the Pi kiosk is recorded with source='api'
    // (apiLookup / offline sync-upload), never 'qr'.
    EntryLog::create([
        'sr_code' => $user->sr_code,
        'full_name' => $user->name,
        'scanned_at' => now(),
        'source' => 'api',
    ]);

    $this->getJson('/api/student/recent-scans?token=' . $this->token)
        ->assertOk()
        ->assertJson(['scanned' => true, 'student_id' => $user->sr_code, 'full_name' => $user->name]);
});

test('recentScan filters by student_id (sr_code)', function () {
    $userA = User::factory()->create(['sr_code' => '23-91919', 'name' => 'Maria Santos']);
    $userB = User::factory()->create(['sr_code' => '23-10101', 'name' => 'Pedro Reyes']);

    // Two pending scans — B's is newest. Asking for A must ONLY return A's.
    EntryLog::create([
        'sr_code' => $userB->sr_code,
        'full_name' => $userB->name,
        'scanned_at' => now()->subSeconds(30),
        'source' => 'qr',
    ]);
    EntryLog::create([
        'sr_code' => $userA->sr_code,
        'full_name' => $userA->name,
        'scanned_at' => now(),
        'source' => 'qr',
    ]);

    $this->getJson('/api/student/recent-scans?student_id=' . $userA->sr_code . '&token=' . $this->token)
        ->assertOk()
        ->assertJson(['scanned' => true, 'student_id' => $userA->sr_code, 'full_name' => $userA->name]);

    // Unknown student -> no scan can match.
    $this->getJson('/api/student/recent-scans?student_id=00-00000&token=' . $this->token)
        ->assertOk()
        ->assertJson(['scanned' => false]);
});

test('storeLog verifies a compliant pass without creating an entry row', function () {
    $user = User::factory()->create(['sr_code' => '23-45454', 'department' => 'CICS', 'sticker_no' => 'S26-100']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-100',
        'valid_until' => now()->addMonth(),
    ]);

    $response = $this->postJson('/api/student/vehicle-log?token=' . $this->token, [
        'plate_number' => $vehicle->plate_number,
        'timestamp' => now()->format('Y-m-d\TH:i:sP'),
        'student_id' => $user->sr_code,
    ]);

    // The YOLO only verifies — the scan owns the EntryRecord.
    $response->assertOk()->assertJson(['status' => 'ok', 'entry_id' => null]);

    expect(EntryRecord::count())->toBe(0);
    expect(EntryLog::where('source', 'yolo')->count())->toBe(1);
});

test('storeLog denies deactivated account', function () {
    $user = User::factory()->create(['sr_code' => '23-56565', 'is_active' => false]);
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);

    $this->postJson('/api/student/vehicle-log?token=' . $this->token, [
        'plate_number' => $vehicle->plate_number,
        'timestamp' => now()->format('Y-m-d\TH:i:sP'),
    ])->assertStatus(403);
});

test('storeLog does not deny an expired account when the vehicle sticker is valid', function () {
    // Vehicles stand alone: the account's expiration_date (stamped once at
    // first registration, never moved by renewals) does not answer for a
    // compliant vehicle at the camera.
    $user = User::factory()->create([
        'sr_code' => '23-67676',
        'expiration_date' => now()->subDay()->toDateString(),
    ]);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'valid_until' => now()->addMonth()->toDateString(),
    ]);

    $this->postJson('/api/student/vehicle-log?token=' . $this->token, [
        'plate_number' => $vehicle->plate_number,
        'timestamp' => now()->format('Y-m-d\TH:i:sP'),
    ])->assertOk();
});

test('storeLog denies expired sticker', function () {
    $user = User::factory()->create(['sr_code' => '23-78787']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'valid_until' => now()->subDay()->toDateString(),
    ]);

    $this->postJson('/api/student/vehicle-log?token=' . $this->token, [
        'plate_number' => $vehicle->plate_number,
        'timestamp' => now()->format('Y-m-d\TH:i:sP'),
    ])->assertStatus(403);
});

test('storeLog returns 404 for unknown plate', function () {
    $this->postJson('/api/student/vehicle-log?token=' . $this->token, [
        'plate_number' => 'NOPE-000',
        'timestamp' => now()->format('Y-m-d\TH:i:sP'),
    ])->assertStatus(404);
});

test('storeViolation logs violation and files the frame without flagging it', function () {
    $user = User::factory()->create(['sr_code' => '23-89898']);
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);

    $response = $this->postJson('/api/student/vehicle-violation?token=' . $this->token, [
        'plate_number' => $vehicle->plate_number,
        'timestamp' => now()->format('Y-m-d\TH:i:sP'),
        'evidence' => UploadedFile::fake()->image('evidence.jpg'),
    ]);

    $response->assertOk()->assertJson(['status' => 'violation_logged']);

    $log = EntryLog::where('source', 'yolo')->first();
    expect($log)->not->toBeNull();
    expect($log->is_flagged)->toBeTrue();
    expect($log->flag_reason)->toBe('Gate Bypass (No QR Scan)');

    // The photo is filed as EVIDENCE — captured, kept, browsable — but a
    // warning is a judgement about it, and the camera does not get to make
    // that: flagged_at stays null until a guard clicks the toggle.
    $frame = CapturedFrame::first();
    expect($frame)->not->toBeNull();
    expect($frame->flagged_at)->toBeNull();
    expect($frame->flagged_by)->toBeNull();

    // ...and the guard's click is the only thing that raises it.
    $guard = \App\Models\Guard::factory()->create(['name' => 'Gate Guard']);
    $this->actingAs($guard, 'guard')
        ->post(route('guard.frames.flag', $frame))
        ->assertOk()
        ->assertJson(['flagged' => true]);

    $frame->refresh();
    expect($frame->flagged_at)->not->toBeNull()
        ->and($frame->flagged_by)->toBe('Gate Guard');
});


test('storeLog dedupes replays via client_id', function () {
    $user = User::factory()->create(['sr_code' => '23-45455', 'department' => 'CICS', 'sticker_no' => 'S26-101']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-101',
        'valid_until' => now()->addMonth(),
    ]);
    $ts = now()->format('Y-m-d\TH:i:sP');
    $clientId = 'replay-abc-123';

    $first = $this->postJson('/api/student/vehicle-log?token=' . $this->token, [
        'plate_number' => $vehicle->plate_number,
        'timestamp' => $ts,
        'student_id' => $user->sr_code,
        'client_id' => $clientId,
    ]);
    $first->assertOk()->assertJson(['status' => 'ok']);

    $second = $this->postJson('/api/student/vehicle-log?token=' . $this->token, [
        'plate_number' => $vehicle->plate_number,
        'timestamp' => $ts,
        'student_id' => $user->sr_code,
        'client_id' => $clientId,
    ]);
    $second->assertOk()->assertJson(['status' => 'already_recorded']);

    // Only ONE yolo trace should exist for this client_id — and zero entry rows.
    expect(EntryLog::where('source', 'yolo')->where('client_id', $clientId)->count())->toBe(1);
    expect(EntryRecord::count())->toBe(0);
});

test('storeViolation dedupes replays via client_id', function () {
    $user = User::factory()->create(['sr_code' => '23-89899']);
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);
    $ts = now()->format('Y-m-d\TH:i:sP');
    $clientId = 'replay-viol-xyz';

    $first = $this->postJson('/api/student/vehicle-violation?token=' . $this->token, [
        'plate_number' => $vehicle->plate_number,
        'timestamp' => $ts,
        'evidence' => UploadedFile::fake()->image('evidence.jpg'),
        'client_id' => $clientId,
    ]);
    $first->assertOk()->assertJson(['status' => 'violation_logged']);

    $second = $this->postJson('/api/student/vehicle-violation?token=' . $this->token, [
        'plate_number' => $vehicle->plate_number,
        'timestamp' => $ts,
        'evidence' => UploadedFile::fake()->image('evidence.jpg'),
        'client_id' => $clientId,
    ]);
    $second->assertOk()->assertJson(['status' => 'already_recorded']);

    expect(EntryLog::where('source', 'yolo')->where('client_id', $clientId)->count())->toBe(1);
});

test('storeLog links the pass to the existing scan entry', function () {
    $user = User::factory()->create(['sr_code' => '23-77701', 'department' => 'CICS', 'sticker_no' => 'S26-701']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-701',
        'vehicle_type' => 'Car',
        'valid_until' => now()->addMonth(),
    ]);

    // The QR scan already logged this visit.
    $scanEntry = EntryRecord::create([
        'sr_code' => $user->sr_code, 'full_name' => $user->name, 'dept' => 'CICS',
        'vehicle_type' => 'Car', 'entry_date' => today()->toDateString(),
        'entry_time' => now()->subMinutes(2)->format('H:i:s'),
        'sticker_no' => 'S26-701', 'sticker_validity' => 'Valid',
    ]);

    $response = $this->postJson('/api/student/vehicle-log?token=' . $this->token, [
        'plate_number' => $vehicle->plate_number,
        'timestamp' => now()->format('Y-m-d\TH:i:sP'),
        'student_id' => $user->sr_code,
    ]);

    // No new row — the pass just references the scan's entry.
    $response->assertOk()->assertJson(['status' => 'ok', 'entry_id' => $scanEntry->id]);

    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(1);
    expect(EntryLog::where('sr_code', $user->sr_code)->where('source', 'yolo')->count())->toBe(1);
});

test('storeLog creates no entry row even without a prior scan', function () {
    $user = User::factory()->create(['sr_code' => '23-77704', 'department' => 'CICS', 'sticker_no' => 'S26-704']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-704',
        'vehicle_type' => 'Car',
        'valid_until' => now()->addMonth(),
    ]);

    $response = $this->postJson('/api/student/vehicle-log?token=' . $this->token, [
        'plate_number' => $vehicle->plate_number,
        'timestamp' => now()->format('Y-m-d\TH:i:sP'),
        'student_id' => $user->sr_code,
    ]);

    $response->assertOk()->assertJson(['status' => 'ok', 'entry_id' => null]);

    // Zero visit rows — only the lightweight yolo trace.
    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(0);
    expect(EntryLog::where('sr_code', $user->sr_code)->where('source', 'yolo')->count())->toBe(1);
});

test('storeLog resolves the vehicle when plate is UNKNOWN and student has one vehicle', function () {
    $user = User::factory()->create(['sr_code' => '23-77702', 'department' => 'CICS', 'sticker_no' => 'S26-702']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-702',
        'vehicle_type' => 'Car',
        'valid_until' => now()->addMonth(),
    ]);

    // The YOLO has no plate recognition — it always sends UNKNOWN.
    $response = $this->postJson('/api/student/vehicle-log?token=' . $this->token, [
        'plate_number' => 'UNKNOWN',
        'timestamp' => now()->format('Y-m-d\TH:i:sP'),
        'student_id' => $user->sr_code,
    ]);

    $response->assertOk()->assertJson(['status' => 'ok']);

    // No entry row — but the trace carries the resolved vehicle details.
    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(0);
    $trace = EntryLog::where('sr_code', $user->sr_code)->where('source', 'yolo')->first();
    expect($trace)->not->toBeNull();
    expect($trace->vehicle_type)->toBe('Car');
    expect($trace->vehicle_type)->not->toBe('Unknown');
});

test('storeLog resolves vehicle from recent scan when student has multiple vehicles', function () {
    $user = User::factory()->create(['sr_code' => '23-77799', 'department' => 'CICS']);
    $car = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-801',
        'vehicle_type' => 'Car',
        'valid_until' => now()->addMonth(),
    ]);
    $motorcycle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-802',
        'vehicle_type' => 'Motorcycle',
        'valid_until' => now()->addMonth(),
    ]);

    // Student just scanned the motorcycle sticker at the gate
    EntryLog::create([
        'sr_code'        => $user->sr_code,
        'full_name'      => $user->name,
        'department'     => $user->department,
        'vehicle_type'   => 'Motorcycle',
        'sticker_number' => 'S26-802',
        'scanned_at'     => now(),
        'source'         => 'api',
    ]);

    $response = $this->postJson('/api/student/vehicle-log?token=' . $this->token, [
        'plate_number' => 'UNKNOWN',
        'timestamp' => now()->format('Y-m-d\TH:i:sP'),
        'student_id' => $user->sr_code,
    ]);

    $response->assertOk()->assertJson(['status' => 'ok']);

    $trace = EntryLog::where('sr_code', $user->sr_code)->where('source', 'yolo')->first();
    expect($trace)->not->toBeNull();
    expect($trace->vehicle_type)->toBe('Motorcycle');
    expect($trace->sticker_number)->toBe('S26-802');
});

test('recentScan finds a guest scan for student_id GUEST', function () {
    EntryLog::create([
        'sr_code' => 'GUEST',
        'full_name' => 'Guest Visitor',
        'scanned_at' => now(),
        'source' => 'api',
    ]);

    $response = $this->getJson('/api/student/recent-scans?student_id=GUEST&token=' . $this->token);

    $response->assertOk()
        ->assertJson(['scanned' => true, 'student_id' => 'GUEST']);

    // Claimed — a second vehicle cannot reuse it.
    expect(EntryLog::where('sr_code', 'GUEST')->first()->consumed_at)->not->toBeNull();
});

test('guest passes are excluded from student record queries', function () {
    EntryRecord::create([
        'sr_code' => 'GUEST', 'full_name' => 'Guest', 'dept' => 'N/A',
        'vehicle_type' => 'N/A', 'entry_date' => today()->toDateString(),
        'entry_time' => '08:00:00', 'sticker_no' => '', 'sticker_validity' => 'Valid',
    ]);
    $user = User::factory()->create(['sr_code' => '23-77703']);
    EntryRecord::create([
        'sr_code' => $user->sr_code, 'full_name' => $user->name, 'dept' => 'CICS',
        'vehicle_type' => 'Car', 'entry_date' => today()->toDateString(),
        'entry_time' => '09:00:00', 'sticker_no' => 'S26-703', 'sticker_validity' => 'Valid',
    ]);

    expect(EntryRecord::count())->toBe(2);
    expect(EntryRecord::excludeGuests()->count())->toBe(1);
    expect(EntryRecord::excludeGuests()->first()->sr_code)->toBe($user->sr_code);
});

test('storeLog accepts is_guest instead of student_id GUEST', function () {
    $response = $this->postJson('/api/student/vehicle-log?token=' . $this->token, [
        'plate_number' => 'UNKNOWN',
        'timestamp' => now()->format('Y-m-d\TH:i:sP'),
        'is_guest' => true,
    ]);

    $response->assertOk()->assertJson(['status' => 'compliant_logged', 'entry_id' => null]);

    expect(EntryRecord::count())->toBe(0);
    expect(EntryLog::where('source', 'yolo')->count())->toBe(0);
});

test('recentScan accepts is_guest instead of student_id GUEST', function () {
    EntryLog::create([
        'sr_code' => 'GUEST',
        'full_name' => 'Guest Visitor',
        'scanned_at' => now(),
        'source' => 'api',
    ]);

    $response = $this->getJson('/api/student/recent-scans?is_guest=1&token=' . $this->token);

    $response->assertOk()
        ->assertJson(['scanned' => true, 'student_id' => 'GUEST']);
});
