<?php

// ============================================================
// TEST: VEHICLE LOG API — ang API para sa LAGDA-YOLO camera.
// Sumusubok sa: requirement ng YOLO token (401 kung wala/mali),
// ang recent-scans (pag-link ng scanned QR sa nakita ng camera),
// ang pag-consume ng scan (1 scan = 1 sasakyan), pag-upload ng
// frame photo, at ang vehicle-pass endpoint.
// ============================================================

use App\Models\User;
use App\Models\Vehicle;
use App\Models\EntryLog;
use App\Models\EntryRecord;
use App\Models\CapturedFrame;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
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
