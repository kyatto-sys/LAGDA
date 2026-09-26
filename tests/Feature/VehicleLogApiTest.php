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

test('storeLog logs a compliant entry', function () {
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

    $response->assertOk()->assertJson(['status' => 'ok']);

    $record = EntryRecord::first();
    expect($record)->not->toBeNull();
    expect($record->sr_code)->toBe($user->sr_code);
    expect($record->sticker_validity)->toBe('Valid');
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

test('storeLog denies expired registration', function () {
    $user = User::factory()->create([
        'sr_code' => '23-67676',
        'expiration_date' => now()->subDay()->toDateString(),
    ]);
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);

    $this->postJson('/api/student/vehicle-log?token=' . $this->token, [
        'plate_number' => $vehicle->plate_number,
        'timestamp' => now()->format('Y-m-d\TH:i:sP'),
    ])->assertStatus(403);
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

test('storeViolation logs violation and captures frame', function () {
    $user = User::factory()->create(['sr_code' => '23-89898']);
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);

    $response = $this->postJson('/api/student/vehicle-violation?token=' . $this->token, [
        'plate_number' => $vehicle->plate_number,
        'timestamp' => now()->format('Y-m-d\TH:i:sP'),
        'evidence' => UploadedFile::fake()->image('evidence.jpg'),
    ]);

    $response->assertOk()->assertJson(['status' => 'violation_logged']);

    expect(EntryLog::where('source', 'yolo')->first())->not->toBeNull();
    expect(CapturedFrame::count())->toBe(1);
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

    // Only ONE yolo entry log + ONE record should exist for this client_id.
    expect(EntryLog::where('source', 'yolo')->where('client_id', $clientId)->count())->toBe(1);
    expect(EntryRecord::count())->toBe(1);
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

test('storeLog flags the second compliant pass on the same day', function () {
    $user = User::factory()->create(['sr_code' => '23-77701', 'department' => 'CICS', 'sticker_no' => 'S26-701']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-701',
        'valid_until' => now()->addMonth(),
    ]);

    // Two passes 20 minutes apart (outside the 15-min scan window,
    // so each one records its own entry).
    $first = [
        'plate_number' => $vehicle->plate_number,
        'timestamp' => now()->subMinutes(20)->format('Y-m-d\TH:i:sP'),
        'student_id' => $user->sr_code,
    ];
    $second = [
        'plate_number' => $vehicle->plate_number,
        'timestamp' => now()->format('Y-m-d\TH:i:sP'),
        'student_id' => $user->sr_code,
    ];

    $this->postJson('/api/student/vehicle-log?token=' . $this->token, $first)->assertOk();
    $this->postJson('/api/student/vehicle-log?token=' . $this->token, $second)->assertOk();

    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(2);

    $latest = EntryRecord::where('sr_code', $user->sr_code)->latest('id')->first();
    expect($latest->flag_reason)->toBe('Multiple Entries');
    expect(EntryLog::where('sr_code', $user->sr_code)->where('source', 'yolo')->where('is_flagged', true)->count())->toBe(1);
});

test('storeLog does not duplicate the scan entry (scan logs, YOLO verifies)', function () {
    $user = User::factory()->create(['sr_code' => '23-77704', 'department' => 'CICS', 'sticker_no' => 'S26-704']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-704',
        'vehicle_type' => 'Car',
        'valid_until' => now()->addMonth(),
    ]);

    // The QR scan already logged this visit 2 minutes ago.
    $scanEntry = EntryRecord::create([
        'sr_code' => $user->sr_code, 'full_name' => $user->name, 'dept' => 'CICS',
        'vehicle_type' => 'Car', 'entry_date' => today()->toDateString(),
        'entry_time' => now()->subMinutes(2)->format('H:i:s'),
        'sticker_no' => 'S26-704', 'sticker_validity' => 'Valid',
    ]);

    $response = $this->postJson('/api/student/vehicle-log?token=' . $this->token, [
        'plate_number' => $vehicle->plate_number,
        'timestamp' => now()->format('Y-m-d\TH:i:sP'),
        'student_id' => $user->sr_code,
    ]);

    $response->assertOk()->assertJson(['status' => 'ok', 'entry_id' => $scanEntry->id]);

    // Still one visit row — plus one lightweight yolo trace, no flag.
    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(1);
    expect(EntryLog::where('sr_code', $user->sr_code)->where('source', 'yolo')->count())->toBe(1);
    expect(EntryLog::where('sr_code', $user->sr_code)->where('is_flagged', true)->count())->toBe(0);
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

    $record = EntryRecord::where('sr_code', $user->sr_code)->first();
    expect($record)->not->toBeNull();
    expect($record->vehicle_type)->toBe('Car');
    expect($record->sticker_no)->toBe('S26-702');
    expect($record->vehicle_type)->not->toBe('Unknown');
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
