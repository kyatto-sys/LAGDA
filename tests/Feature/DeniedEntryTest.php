<?php

// ============================================================
// TEST: DENIED ENTRIES — students the gate refused.
//
// A refusal used to leave nothing behind anywhere. The guard saw DENIED, the
// kiosk saw DENIED, and the server kept no record, so a student turned away
// every morning for a month left no trace an admin could find.
//
// The part these tests care most about is where the row does NOT go. The
// YOLO camera asks recentScan() whether a vehicle was legitimately scanned,
// and it answers out of entry_logs. A refused scan in that table would tell the
// camera the student had passed, and the gate would wave through a car it had
// just turned away for an expired sticker — with no violation raised at all.
// That is the reason this is its own table and not a row in the logs.
// ============================================================

use App\Helpers\DeniedScan;
use App\Models\CapturedFrame;
use App\Models\DeniedEntry;
use App\Models\EntryLog;
use App\Models\EntryRecord;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    // THE DAY IS PINNED, and it has to be. A sticker's coding day is read
    // off its last digit (S26-405 codes on Wednesday), and a vehicle that
    // is CODING today is turned away at the gate — so a test that scans a
    // sticker without saying what day it is passes on four days of the
    // week and fails on the fifth. This one is a SATURDAY, like the other
    // gate tests: nothing codes on a weekend, so every sticker here is
    // free to be whatever the test needs it to be. (The coding-day test
    // below pins its own Monday.)
    \Illuminate\Support\Carbon::setTestNow('2026-10-17 09:00:00');

    $this->admin = \App\Models\Admin::create([
        'name' => 'Test Admin',
        'email' => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($this->admin, 'admin');

    Storage::fake('public');
});

// A refusal and a rapid re-entry share one table now — same columns, same
// person, same question of why — so there is no separate tab to open.
function deniedTabHtml($test): string
{
    return $test->get(route('admin.flagged_entries'))->assertOk()->getContent();
}

// ---- the gate writes the refusal down ----

test('a student refused for an expired sticker is written down', function () {
    $user = User::factory()->create(['sr_code' => '23-40001', 'name' => 'Expired Sticker']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-400',
        'valid_until' => now()->subDay(),
    ]);

    $guard = \App\Models\Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $qr = Crypt::encryptString($user->sr_code . '|' . $vehicle->sticker_number);
    $this->post(route('guard.scan_qr.post'), ['qr_code' => $qr])->assertRedirect();

    $row = DeniedEntry::where('sr_code', $user->sr_code)->first();

    expect($row)->not->toBeNull();
    expect($row->flag_reason)->toBe('Expired sticker');
    expect($row->full_name)->toBe('Expired Sticker');
    expect($row->sticker_no)->toBe('S26-400');
    expect($row->denied_at)->not->toBeNull();
});

test('an expired account does not turn away a vehicle with its own valid sticker', function () {
    // The vehicles of one student stand alone. The account's expiration_date
    // is stamped once at first registration and never moves with renewals —
    // used as a gate key it would turn away vehicle 2 a year after vehicle 1
    // was approved, even with a sticker renewed only last month. A person
    // nobody wants inside is deactivated (is_active), not expired.
    $user = User::factory()->create([
        'sr_code' => '23-40002',
        'name' => 'Expired Account',
        'expiration_date' => now()->subDays(3),
    ]);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-401',
        'valid_until' => now()->addYear(),
    ]);

    $guard = \App\Models\Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $qr = Crypt::encryptString($user->sr_code . '|' . $vehicle->sticker_number);
    $this->post(route('guard.scan_qr.post'), ['qr_code' => $qr])->assertRedirect();

    expect(DeniedEntry::where('sr_code', $user->sr_code)->count())->toBe(0);
    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(1);
});

test('a coding-day refusal from the kiosk is written down', function () {
    // CodingDay is a map, not a stored row: it bans stickers ending 0 and 9
    // on a Monday. So the sticker has to be chosen for the day, not the day
    // for the sticker.
    Carbon\Carbon::setTestNow('2026-10-12 09:00:00');   // a Monday

    $user = User::factory()->create(['sr_code' => '23-40003', 'name' => 'Coding Today']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-400',                  // ends 0 -> coded Monday
        'valid_until' => now()->addYear(),
    ]);

    $guard = \App\Models\Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $qr = Crypt::encryptString($user->sr_code . '|' . $vehicle->sticker_number);
    $this->postJson('/api/verify-qr?token=' . config('app.yolo_api_token'), ['qr_code' => $qr])
        ->assertOk()
        ->assertJsonPath('status', 'DENIED')
        ->assertJsonPath('reason', 'CODING_DAY');

    $row = DeniedEntry::where('sr_code', $user->sr_code)->first();

    expect($row)->not->toBeNull();
    expect($row->flag_reason)->toBe('Coding day');
    expect($row->denied_at)->not->toBeNull();

    Carbon\Carbon::setTestNow();
});

// ---- and nowhere it could do harm ----

test('a refused scan is never written into the entry logs', function () {
    $user = User::factory()->create(['sr_code' => '23-40004']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-403',
        'valid_until' => now()->subDay(),
    ]);

    $guard = \App\Models\Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $qr = Crypt::encryptString($user->sr_code . '|' . $vehicle->sticker_number);
    $this->post(route('guard.scan_qr.post'), ['qr_code' => $qr]);

    expect(DeniedEntry::where('sr_code', $user->sr_code)->count())->toBe(1);

    // This is the one that matters. recentScan() answers the YOLO camera out
    // of entry_logs; a refused scan found there would be read as "legitimately
    // scanned, do not report a violation" and the car would be waved through.
    expect(EntryLog::where('sr_code', $user->sr_code)->count())->toBe(0);
    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(0);
});

test('a refused scan is not something the camera can be told is a pass', function () {
    $user = User::factory()->create(['sr_code' => '23-40005']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-404',
        'plate_number' => 'ABC-404',
        'valid_until' => now()->subDay(),
    ]);

    $guard = \App\Models\Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $qr = Crypt::encryptString($user->sr_code . '|' . $vehicle->sticker_number);
    $this->post(route('guard.scan_qr.post'), ['qr_code' => $qr]);

    // The end-to-end consequence: the camera must not find a pass.
    $this->getJson('/api/student/recent-scans?plate_number=ABC-404&token=' . config('app.yolo_api_token'))
        ->assertOk()
        ->assertJsonPath('scanned', false);
});

test('a scan that matched nothing is not recorded', function () {
    // A misread QR or an idle kiosk tells an admin nothing. Recording those
    // would bury the refusals worth acting on under rows that mean nothing.
    $guard = \App\Models\Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $this->post(route('guard.scan_qr.post'), ['qr_code' => 'totally-not-a-real-qr']);

    expect(DeniedEntry::count())->toBe(0);
});

test('a normal entry is not recorded as a refusal', function () {
    $user = User::factory()->create(['sr_code' => '23-40006']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-405',
        'valid_until' => now()->addYear(),
    ]);

    $guard = \App\Models\Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $qr = Crypt::encryptString($user->sr_code . '|' . $vehicle->sticker_number);
    $this->post(route('guard.scan_qr.post'), ['qr_code' => $qr]);

    expect(DeniedEntry::count())->toBe(0);
    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(1);
});

test('a failure to record the refusal never stops the gate', function () {
    // Losing the record is bad. Refusing to open the gate is worse. So the
    // helper swallows its own failure and the scan carries on being refused.
    DeniedEntry::creating(function () {
        throw new \RuntimeException('the database is having a bad day');
    });

    $user = User::factory()->create(['sr_code' => '23-40007']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-406',
        'valid_until' => now()->subDay(),
    ]);

    // A throw here fails the test outright, which is the assertion.
    $recorded = DeniedScan::record($user, $vehicle, DeniedScan::EXPIRED_STICKER);

    expect($recorded)->toBeNull();
    expect(DeniedEntry::count())->toBe(0);

    // And the gate still says no.
    $guard = \App\Models\Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $qr = Crypt::encryptString($user->sr_code . '|' . $vehicle->sticker_number);
    $this->post(route('guard.scan_qr.post'), ['qr_code' => $qr])->assertRedirect();
});

// ---- on the flagged entries page ----

test('the refusal is listed in the student table', function () {
    DeniedEntry::create([
        'sr_code' => '23-40008',
        'full_name' => 'Turned Away',
        'department' => 'CICS',
        'vehicle_type' => 'Car',
        'sticker_no' => 'S26-407',
        'flag_reason' => DeniedScan::EXPIRED_STICKER,
        'denied_at' => now(),
    ]);

    $html = deniedTabHtml($this);

    expect($html)->toContain('23-40008');
    expect($html)->toContain('Turned Away');
    expect($html)->toContain('Expired sticker');
});

test('a refusal and a rapid re-entry share one ordered table', function () {
    // They are the same columns about the same person, so they are one list —
    // an admin chasing a repeated student reads it and it is the whole of it.
    EntryLog::create([
        'sr_code' => '23-40016', 'full_name' => 'Came Back Twice',
        'is_flagged' => true, 'flag_reason' => 'Multiple Entry',
        'scanned_at' => now()->subMinutes(30), 'source' => 'qr',
    ]);
    DeniedEntry::create([
        'sr_code' => '23-40017', 'full_name' => 'Turned Away Newer',
        'flag_reason' => DeniedScan::CODING_DAY,
        'denied_at' => now(),
    ]);

    $html = deniedTabHtml($this);

    expect($html)->toContain('23-40016');
    expect($html)->toContain('23-40017');

    // Newest first, across both tables — the merge is the point of combining
    // them, and two separately-ordered lists would not be a list.
    expect(strpos($html, '23-40017'))->toBeLessThan(strpos($html, '23-40016'));
});

test('the refusal can be unflagged without erasing the record of it', function () {
    $row = DeniedEntry::create([
        'sr_code' => '23-40010', 'full_name' => 'Permanent Fact',
        'flag_reason' => DeniedScan::EXPIRED_ACCOUNT,
        'denied_at' => now(),
    ]);

    expect(deniedTabHtml($this))
        ->toContain('/admin/flagged/denied/' . $row->id . '/clear');

    $this->patch(route('admin.flagged_entries.clear_denied', $row->id))->assertRedirect();

    // Marked, not deleted. A refusal is the record of somebody being turned
    // away at the gate and is not the admin's to erase — it stops being shown
    // and stops counting, which is all unflag ever meant.
    expect(DeniedEntry::whereKey($row->id)->exists())->toBeTrue();
    expect($row->fresh()->cleared_at)->not->toBeNull();
    expect(deniedTabHtml($this))->not->toContain('Permanent Fact');
});

test('a cleared refusal stops counting towards the tab', function () {
    DeniedEntry::create([
        'sr_code' => '23-40015', 'full_name' => 'Already Handled',
        'flag_reason' => DeniedScan::EXPIRED_STICKER,
        'denied_at' => now(), 'cleared_at' => now(),
    ]);

    expect(deniedTabHtml($this))->not->toContain('Already Handled');
});

test('the search box reaches the denials too', function () {
    DeniedEntry::create([
        'sr_code' => '23-40011', 'full_name' => 'Findable Person',
        'flag_reason' => DeniedScan::EXPIRED_STICKER,
        'denied_at' => now(),
    ]);
    DeniedEntry::create([
        'sr_code' => '23-40012', 'full_name' => 'Somebody Else',
        'flag_reason' => DeniedScan::EXPIRED_STICKER,
        'denied_at' => now(),
    ]);

    $html = $this->get(route('admin.flagged_entries', ['search' => 'Findable']))
        ->assertOk()->getContent();

    expect($html)->toContain('Findable Person');
    expect($html)->not->toContain('Somebody Else');
});

test('the date filter reaches the denials too', function () {
    $yesterday = now()->subDay();

    DeniedEntry::create([
        'sr_code' => '23-40013', 'full_name' => 'Yesterday Turned Away',
        'flag_reason' => DeniedScan::EXPIRED_STICKER,
        'denied_at' => $yesterday,
    ]);
    DeniedEntry::create([
        'sr_code' => '23-40014', 'full_name' => 'Today Turned Away',
        'flag_reason' => DeniedScan::EXPIRED_STICKER,
        'denied_at' => now(),
    ]);

    $html = $this->get(route('admin.flagged_entries', ['date' => $yesterday->toDateString()]))
        ->assertOk()->getContent();

    expect($html)->toContain('Yesterday Turned Away');
    expect($html)->not->toContain('Today Turned Away');
});

test('the table says so when nothing is flagged', function () {
    expect(deniedTabHtml($this))->toContain('Nothing flagged yet');
});
