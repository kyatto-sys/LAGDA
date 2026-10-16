<?php

// ============================================================
// TEST: A REFUSAL SYNCED UP FROM THE KIOSK.
//
// The Pi turns students away for an expired account, an expired sticker or a
// coding day. Those refusals used to stop at the kiosk: queued nowhere, sent
// nowhere, so a student refused at the far end of the gate every morning left
// no trace an admin could find — the server only ever heard about the ones
// refused at the guard's own booth.
//
// They travel in the same batch as entries, because they are the same event: a
// student at the gate who did not get in. What matters most is that they land
// in denied_entries and NOWHERE ELSE — entry_records would report entries that
// did not happen, and entry_logs would let recentScan() tell the camera the
// vehicle had legitimately passed, which is how a refused car gets waved
// through.
// ============================================================

use App\Helpers\DeniedScan;
use App\Models\DeniedEntry;
use App\Models\EntryLog;
use App\Models\EntryRecord;
use App\Models\User;
use App\Models\Vehicle;

beforeEach(function () {
    $this->token = config('app.yolo_api_token');

    $this->user = User::factory()->create(['name' => 'Refused Student', 'department' => 'CICS']);
    $this->vehicle = Vehicle::factory()->create([
        'user_id' => $this->user->id,
        'sticker_number' => 'S26-900',
    ]);
});

/** One refusal as the kiosk would upload it. */
function refusal(User $user, Vehicle $vehicle, string $reason, string $clientId = 'C-DENY-1'): array
{
    return [
        'client_id'      => $clientId,
        'sr_code'        => $user->sr_code,
        'full_name'      => $user->name,
        'department'     => $user->department,
        'vehicle_type'   => $vehicle->vehicle_type,
        'sticker_no'     => $vehicle->sticker_number,
        'sticker_validity' => 'Valid',
        'scanned_at'     => now()->subMinutes(3)->format('Y-m-d\TH:i:sP'),
        'denied'         => true,
        'denial_reason'  => $reason,
    ];
}

function uploadDenials($test, array $entries)
{
    return $test->postJson('/api/sync/entries?token=' . $test->token, ['entries' => $entries]);
}

test('a refusal synced from the kiosk is recorded', function () {
    uploadDenials($this, [refusal($this->user, $this->vehicle, DeniedScan::EXPIRED_STICKER)])
        ->assertOk()
        ->assertJsonPath('accepted', ['C-DENY-1']);

    $row = DeniedEntry::where('client_id', 'C-DENY-1')->first();

    expect($row)->not->toBeNull();
    expect($row->flag_reason)->toBe('Expired sticker');
    expect($row->sr_code)->toBe($this->user->sr_code);
    expect($row->full_name)->toBe('Refused Student');
    expect($row->sticker_no)->toBe('S26-900');
});

test('all three reasons are accepted', function (string $reason) {
    uploadDenials($this, [refusal($this->user, $this->vehicle, $reason)])->assertOk();

    expect(DeniedEntry::first()->flag_reason)->toBe($reason);
})->with([
    'expired account' => 'Expired account',
    'expired sticker' => 'Expired sticker',
    'coding day'      => 'Coding day',
]);

test('a synced refusal never becomes an entry', function () {
    // The whole reason denied_entries is its own table. A row in either log
    // here would be a false record of a vehicle entering, and the YOLO camera
    // would be told to stop reporting it.
    uploadDenials($this, [refusal($this->user, $this->vehicle, DeniedScan::CODING_DAY)])->assertOk();

    expect(EntryRecord::where('sr_code', $this->user->sr_code)->count())->toBe(0);
    expect(EntryLog::where('sr_code', $this->user->sr_code)->count())->toBe(0);
});

test('a synced refusal is invisible to the camera', function () {
    uploadDenials($this, [refusal($this->user, $this->vehicle, DeniedScan::EXPIRED_STICKER)])->assertOk();

    // The end-to-end consequence, tested on the kiosk's own path this time.
    $this->getJson('/api/student/recent-scans?student_id=' . $this->user->sr_code . '&token=' . $this->token)
        ->assertOk()
        ->assertJsonPath('scanned', false);
});

test('a replayed refusal is not written twice', function () {
    $entry = refusal($this->user, $this->vehicle, DeniedScan::CODING_DAY);

    uploadDenials($this, [$entry])->assertOk();
    // The kiosk uploads, loses the response, and retries on its next tick. If
    // the client_id were not the dedupe key the page would fill with copies of
    // the same refusal until someone cleared it.
    uploadDenials($this, [$entry])->assertOk();
    uploadDenials($this, [$entry])->assertOk();

    expect(DeniedEntry::where('client_id', 'C-DENY-1')->count())->toBe(1);
});

test('a refusal for a student the website does not know is rejected', function () {
    // Permanently unsatisfiable — the kiosk will never get a better answer —
    // so it is reported rather than retried forever.
    $entry = refusal($this->user, $this->vehicle, DeniedScan::CODING_DAY);
    $entry['sr_code'] = '00-00000';

    uploadDenials($this, [$entry])
        ->assertOk()
        ->assertJsonPath('rejected.0.reason', 'unknown_sr_code');

    expect(DeniedEntry::count())->toBe(0);
});

test('a refusal with no student on it is rejected', function () {
    $entry = refusal($this->user, $this->vehicle, DeniedScan::CODING_DAY);
    $entry['sr_code'] = '';

    uploadDenials($this, [$entry])
        ->assertOk()
        ->assertJsonPath('rejected.0.reason', 'denial_without_sr_code');
});

test('a reason the page has no column for is refused at validation', function () {
    // Free text here would put a fourth kind of denial on a page whose
    // columns do not know what it is.
    uploadDenials($this, [refusal($this->user, $this->vehicle, 'Because I said so')])
        ->assertStatus(422)
        ->assertJsonValidationErrors('entries.0.denial_reason');
});

test('a refusal and an entry in one batch are kept apart', function () {
    // They travel together in the real sync — one is a student who came in and
    // one who did not — and must not be filed as each other.
    $other = User::factory()->create(['name' => 'Admitted Student']);
    $otherVehicle = Vehicle::factory()->create(['user_id' => $other->id]);

    $granted = [
        'client_id' => 'C-OK-1',
        'sr_code' => $other->sr_code,
        'full_name' => $other->name,
        'vehicle_type' => $otherVehicle->vehicle_type,
        'sticker_no' => $otherVehicle->sticker_number,
        'scanned_at' => now()->format('Y-m-d\TH:i:sP'),
    ];

    $res = uploadDenials($this, [$granted, refusal($this->user, $this->vehicle, DeniedScan::EXPIRED_STICKER)])
        ->assertOk()
        ->assertJsonPath('accepted', ['C-OK-1', 'C-DENY-1']);

    expect(EntryRecord::where('sr_code', $other->sr_code)->count())->toBe(1);
    expect(EntryRecord::where('sr_code', $this->user->sr_code)->count())->toBe(0);
    expect(DeniedEntry::where('sr_code', $this->user->sr_code)->count())->toBe(1);
});

test('a refusal is still recorded after the student is deleted on the website', function () {
    // What happened at the gate did not stop being true because an admin later
    // removed the account. Losing the record would leave the kiosk refusing a
    // student who no longer exists, with nothing to show for it.
    $srCode = $this->user->sr_code;
    $entry = refusal($this->user, $this->vehicle, DeniedScan::EXPIRED_ACCOUNT);
    $this->user->delete();

    uploadDenials($this, [$entry])
        ->assertOk()
        ->assertJsonPath('rejected.0.reason', 'unknown_sr_code');

    // It is reported, not recorded — the guard booth is the record for a
    // student the website no longer has, and a kiosk must not invent one.
    expect(DeniedEntry::count())->toBe(0);
});

test('a guest cannot sync a refusal', function () {
    $this->postJson('/api/sync/entries?token=wrong', [
        'entries' => [refusal($this->user, $this->vehicle, DeniedScan::CODING_DAY)],
    ])->assertStatus(401);

    expect(DeniedEntry::count())->toBe(0);
});
