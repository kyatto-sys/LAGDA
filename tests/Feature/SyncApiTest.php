<?php

// ============================================================
// TEST: SYNC API — ang OFFLINE SYNC ng Pi kiosk.
// Sumusubok sa /api/sync/* endpoints: health check, pag-download ng
// mga estudyante/sasakyan (may since filter para incremental), at ang
// pag-upload ng entry records (may duplicate protection sa client_id).
// ============================================================

use App\Models\User;
use App\Models\Vehicle;
use App\Models\EntryLog;
use App\Models\EntryRecord;

beforeEach(function () {
    $this->token = config('app.yolo_api_token');
});

test('sync health returns ok', function () {
    $this->getJson('/api/sync/health?token=' . $this->token)
        ->assertOk()
        ->assertJson(['status' => 'ok']);
});

test('sync students returns user and vehicle payloads', function () {
    $user = User::factory()->create([
        'name' => 'Maria Santos',
        'department' => 'CICS',
        'is_active' => true,
    ]);
    $vehicle = Vehicle::factory()->create(['user_id' => $user->id]);

    $this->getJson('/api/sync/students?token=' . $this->token)
        ->assertOk()
        ->assertJson(['status' => 'ok'])
        ->assertJsonPath('students.0.sr_code', $user->sr_code)
        ->assertJsonPath('students.0.name', 'Maria Santos')
        ->assertJsonPath('vehicles.0.sticker_number', $vehicle->sticker_number);
});

test('sync students respects the since filter', function () {
    $old = User::factory()->create();
    \Illuminate\Support\Facades\DB::table('users')
        ->where('id', $old->id)
        ->update(['updated_at' => now()->subDays(2)]);

    $new = User::factory()->create();
    \Illuminate\Support\Facades\DB::table('users')
        ->where('id', $new->id)
        ->update(['updated_at' => now()->addMinute()]);

    $since = now()->subDay()->toIso8601String();
    $this->getJson('/api/sync/students?since=' . urlencode($since) . '&token=' . $this->token)
        ->assertOk()
        ->assertJsonCount(1, 'students')
        ->assertJsonPath('students.0.sr_code', $new->sr_code);
});

test('sync entries uploads pending offline entries and dedupes by client_id', function () {
    $user = User::factory()->create(['department' => 'CAS']);

    $base = [
        'sr_code'          => $user->sr_code,
        'full_name'        => $user->name,
        'department'       => 'CAS',
        'vehicle_type'     => 'Sedan',
        'sticker_no'       => 'S26-100',
        'sticker_validity' => 'Valid',
        'scanned_at'       => now()->subMinutes(5)->format('Y-m-d\TH:i:sP'),
    ];

    $entries = [
        array_merge(['client_id' => 'C-0001'], $base),
        array_merge(['client_id' => 'C-0001'], $base),
    ];

    $this->postJson('/api/sync/entries?token=' . $this->token, ['entries' => $entries])
        ->assertOk()
        ->assertJson(['status' => 'ok', 'accepted' => ['C-0001']]);

    expect(EntryRecord::count())->toBe(1)
        ->and(EntryLog::count())->toBe(1)
        ->and(EntryLog::first()->client_id)->toBe('C-0001');
});