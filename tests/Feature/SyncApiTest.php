<?php

// ============================================================
// TEST: SYNC API — the OFFLINE SYNC of the Pi kiosk.
// Tests the /api/sync/* endpoints: health check, downloading
// students/vehicles (with a since filter for incremental sync), and
// uploading entry records (with duplicate protection via client_id).
// ============================================================

use App\Models\User;
use App\Helpers\EntryFlag;
use App\Models\Vehicle;
use App\Models\EntryLog;
use App\Models\EntryRecord;
use App\Models\GuestRecord;
use App\Models\GuestSlot;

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

    $this->getJson('/api/sync/data?token=' . $this->token)
        ->assertOk()
        ->assertJson(['status' => 'ok'])
        ->assertJsonPath('students.0.sr_code', $user->sr_code)
        ->assertJsonPath('students.0.name', 'Maria Santos')
        ->assertJsonPath('vehicles.0.sticker_number', $vehicle->sticker_number);
});

test('sync students returns guest slots for offline guest verification', function () {
    GuestSlot::create([
        'slot_code'  => 'GUEST-001',
        'guest_name' => 'Yvaine Limo',
        'status'     => 'OCCUPIED',
    ]);

    $this->getJson('/api/sync/data?token=' . $this->token)
        ->assertOk()
        ->assertJson(['status' => 'ok'])
        ->assertJsonPath('guest_slots.0.slot_code', 'GUEST-001')
        ->assertJsonPath('guest_slots.0.guest_name', 'Yvaine Limo')
        ->assertJsonPath('guest_slots.0.status', 'OCCUPIED');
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
    $this->getJson('/api/sync/data?since=' . urlencode($since) . '&token=' . $this->token)
        ->assertOk()
        ->assertJsonCount(1, 'students')
        ->assertJsonPath('students.0.sr_code', $new->sr_code);
});

test('sync data reports the roster totals for the pi to compare against', function () {
    // The kiosk compares these totals with its own cache after every pull:
    // a mismatch means a hard delete slipped past the `since` filter (a
    // deleted row has no updated_at left to report), and the next tick
    // pulls the whole roster instead of waiting for the daily reconcile.
    $user = User::factory()->create();
    Vehicle::factory()->create(['user_id' => $user->id]);

    $this->getJson('/api/sync/data?token=' . $this->token)
        ->assertOk()
        ->assertJsonPath('students_count', 1)
        ->assertJsonPath('vehicles_count', 1);
});

test('sync counts stay whole when the since filter trims the list', function () {
    // The count is the roster TOTAL, not the size of this answer: an
    // incremental pull lists only what changed, and it is the "everyone"
    // number that lets the Pi notice who went missing.
    $old = User::factory()->create();
    \Illuminate\Support\Facades\DB::table('users')
        ->where('id', $old->id)
        ->update(['updated_at' => now()->subDays(2)]);

    $since = now()->subDay()->toIso8601String();
    $this->getJson('/api/sync/data?since=' . urlencode($since) . '&token=' . $this->token)
        ->assertOk()
        ->assertJsonCount(0, 'students')
        ->assertJsonPath('students_count', 1);
});

test('sync students respects the since filter for guest slots', function () {
    $slot = GuestSlot::create([
        'slot_code'  => 'GUEST-001',
        'guest_name' => 'Yvaine Limo',
        'status'     => 'OCCUPIED',
    ]);
    \Illuminate\Support\Facades\DB::table('guest_slots')
        ->where('id', $slot->id)
        ->update(['updated_at' => now()->subDays(2)]);

    $since = now()->subDay()->toIso8601String();
    $this->getJson('/api/sync/data?since=' . urlencode($since) . '&token=' . $this->token)
        ->assertOk()
        ->assertJsonCount(0, 'guest_slots');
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

test('sync entries uploads an offline guest entry to guest_records', function () {
    GuestSlot::create([
        'slot_code'  => 'GUEST-001',
        'guest_name' => 'Yvaine Limo',
        'status'     => 'OCCUPIED',
    ]);

    $entries = [[
        'client_id'    => 'G-0001',
        'sr_code'      => '',
        'full_name'    => 'Yvaine Limo',
        'department'   => '',
        'vehicle_type' => '',
        'sticker_no'   => 'GUEST-001',
        'sticker_validity' => '',
        'flag_reason'  => null,
        'scanned_at'   => now()->subMinutes(3)->format('Y-m-d\TH:i:sP'),
        'is_guest'     => true,
        'slot_code'    => 'GUEST-001',
    ]];

    $this->postJson('/api/sync/entries?token=' . $this->token, ['entries' => $entries])
        ->assertOk()
        ->assertJson(['status' => 'ok', 'accepted' => ['G-0001']]);

    expect(GuestRecord::count())->toBe(1)
        ->and(GuestRecord::first()->client_id)->toBe('G-0001')
        ->and(GuestRecord::first()->full_name)->toBe('Yvaine Limo')
        ->and(GuestRecord::first()->qr_code)->toBe('GUEST-001');

    // Guest scan also leaves a GUEST entry log so YOLO can match the pass.
    $log = EntryLog::where('sr_code', 'GUEST')->first();
    expect($log)->not->toBeNull();
    expect($log->source)->toBe('api');
    expect($log->client_id)->toBe('G-0001');
});

test('sync entries dedupes offline guest entries by client_id', function () {
    GuestSlot::create([
        'slot_code'  => 'GUEST-001',
        'guest_name' => 'Yvaine Limo',
        'status'     => 'OCCUPIED',
    ]);

    $entry = [
        'client_id'    => 'G-0002',
        'sr_code'      => '',
        'full_name'    => 'Yvaine Limo',
        'is_guest'     => true,
        'slot_code'    => 'GUEST-001',
        'scanned_at'   => now()->subMinutes(2)->format('Y-m-d\TH:i:sP'),
    ];

    $this->postJson('/api/sync/entries?token=' . $this->token, ['entries' => [$entry, $entry]])
        ->assertOk()
        ->assertJson(['status' => 'ok', 'accepted' => ['G-0002']]);

    expect(GuestRecord::count())->toBe(1);
});

test('sync entries rejects a guest entry with an unknown slot', function () {
    $entries = [[
        'client_id'    => 'G-0003',
        'sr_code'      => '',
        'full_name'    => 'Unknown Visitor',
        'is_guest'     => true,
        'slot_code'    => 'GUEST-999',
        'scanned_at'   => now()->subMinutes(1)->format('Y-m-d\TH:i:sP'),
    ]];

    $this->postJson('/api/sync/entries?token=' . $this->token, ['entries' => $entries])
        ->assertOk()
        ->assertJsonPath('accepted', [])
        ->assertJsonPath('rejected.0.reason', 'unknown_guest_slot');

    expect(GuestRecord::count())->toBe(0);
});

test('sync entries flags the second offline entry on the same day', function () {
    $user = User::factory()->create(['department' => 'CAS']);

    $base = [
        'sr_code'          => $user->sr_code,
        'full_name'        => $user->name,
        'department'       => 'CAS',
        'vehicle_type'     => 'Sedan',
        'sticker_no'       => 'S26-200',
        'sticker_validity' => 'Valid',
        'scanned_at'       => now()->subMinutes(5)->format('Y-m-d\TH:i:sP'),
    ];

    $entries = [
        array_merge(['client_id' => 'C-FLAG-1'], $base),
        array_merge(['client_id' => 'C-FLAG-2'], $base),
    ];

    $this->postJson('/api/sync/entries?token=' . $this->token, ['entries' => $entries])
        ->assertOk()
        ->assertJsonPath('accepted', ['C-FLAG-1', 'C-FLAG-2']);

    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(2);

    $latest = EntryRecord::where('sr_code', $user->sr_code)->latest('id')->first();
    expect($latest->flag_reason)->toBe(EntryFlag::RAPID_RE_ENTRY);
    expect(EntryLog::where('sr_code', $user->sr_code)->where('is_flagged', true)->count())->toBe(1);
});

test('sync data hands the kiosk the scans it never saw happen', function () {
    $user = User::factory()->create();

    // A scan taken at the guard's browser (lands in entry_logs).
    EntryLog::create([
        'sr_code'    => $user->sr_code,
        'full_name'  => $user->name,
        'scanned_at' => now()->subMinutes(3),
    ]);

    // A manually recorded entry (entry_records keeps date and time apart).
    EntryRecord::create([
        'sr_code'     => $user->sr_code,
        'full_name'   => $user->name,
        'dept'        => 'CICS',
        'sticker_no'  => 'S26-100',
        'vehicle_type'=> 'Sedan',
        'sticker_validity' => 'Valid',
        'entry_date'  => now()->toDateString(),
        'entry_time'  => now()->subMinutes(4)->format('H:i:s'),
    ]);

    // A guest scan: the kiosk never flags a guest, so it never needs one.
    EntryLog::create(['sr_code' => 'GUEST', 'full_name' => 'Guest', 'scanned_at' => now()]);

    $this->getJson('/api/sync/data?token=' . $this->token)
        ->assertOk()
        ->assertJsonCount(2, 'entries')
        ->assertJsonPath('entries.0.sr_code', $user->sr_code)
        ->assertJsonPath('entries.1.sr_code', $user->sr_code);
});

test('sync data hands over entries since the watermark, capped on a full sync', function () {
    $user = User::factory()->create();

    $fresh = EntryLog::create([
        'sr_code'    => $user->sr_code,
        'full_name'  => $user->name,
        'scanned_at' => now(),
    ]);
    $stale = EntryLog::create([
        'sr_code'    => $user->sr_code,
        'full_name'  => $user->name,
        'scanned_at' => now()->subDays(3),
    ]);
    // Backdate when the row was FILED, not when it was scanned: the pull is
    // incremental on created_at, like every other collection above.
    \Illuminate\Support\Facades\DB::table('entry_logs')
        ->where('id', $stale->id)
        ->update(['created_at' => now()->subDays(3)]);

    $since = now()->subDay()->toIso8601String();
    $this->getJson('/api/sync/data?since=' . urlencode($since) . '&token=' . $this->token)
        ->assertOk()
        ->assertJsonCount(1, 'entries')
        ->assertJsonPath('entries.0.sr_code', $user->sr_code);

    // A first sync has no watermark: capped at the last 24 hours, so a fresh
    // Pi is not handed years of scans it will never read (it only ever looks
    // back fifteen minutes).
    $this->getJson('/api/sync/data?token=' . $this->token)
        ->assertOk()
        ->assertJsonCount(1, 'entries');
});
