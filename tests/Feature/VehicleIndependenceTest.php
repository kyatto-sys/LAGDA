<?php

// ============================================================
// TEST: VEHICLES OF ONE STUDENT STAND ALONE.
//
// Two vehicles, one student — two fates. The account used to answer for
// both: its expiration_date (stamped once at first registration and never
// moved by renewals) could turn away a vehicle whose own sticker was
// renewed only last month, and the rapid-re-entry flag counted a scan of
// vehicle 1 against vehicle 2 because both shared one SR code.
//
// Every gate decision now reads the SCANNED vehicle: its own sticker, its
// own coding day, its own fifteen-minute window. These walk the real paths
// end to end — the guard's browser, the kiosk's verify-qr, and the offline
// sync upload — because the leak was never in the helper alone; it was in
// what the callers handed it.
// ============================================================

use App\Helpers\CodingDay;
use App\Helpers\DeniedScan;
use App\Models\DeniedEntry;
use App\Models\EntryRecord;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Crypt;

// A sticker whose ending digit is NOT coded today. The entry paths answer
// for coding day after expiry, so a grant that must survive every check has
// to be free of it on whatever date the suite runs.
function independenceSticker(int $seed): string
{
    $today = now()->format('l');

    foreach (range(0, 9) as $digit) {
        $sticker = sprintf('S26-9%02d', ($seed * 10 + $digit) % 100);

        if (CodingDay::forSticker($sticker) !== $today) {
            return $sticker;
        }
    }

    throw new RuntimeException('every digit is coded on a ' . $today);
}

function independenceStudent(string $srCode): User
{
    return User::factory()->create([
        'sr_code' => $srCode,
        'name' => 'Two Vehicles',
        // The account's own date is in the past — vehicle 1's registration
        // year ended. Vehicle 2's sticker was renewed since, and that is the
        // whole question: does the old account date still veto it?
        'expiration_date' => now()->subDays(3),
    ]);
}

test('an expired vehicle 1 does not turn away vehicle 2 at the booth', function () {
    $user = independenceStudent('23-70001');
    $expired = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => independenceSticker(1),
        'valid_until' => now()->subDay(),
    ]);
    $renewed = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => independenceSticker(2),
        'valid_until' => now()->addYear(),
    ]);

    $guard = \App\Models\Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    // Vehicle 2, in its own right: granted, recorded, nothing refused.
    $this->post(route('guard.scan_qr.post'), [
        'qr_code' => Crypt::encryptString($user->sr_code . '|' . $renewed->sticker_number),
    ]);

    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(1)
        ->and(DeniedEntry::count())->toBe(0);

    // Vehicle 1 answers for itself: refused, with the sticker's own reason —
    // never the account's.
    $this->post(route('guard.scan_qr.post'), [
        'qr_code' => Crypt::encryptString($user->sr_code . '|' . $expired->sticker_number),
    ]);

    expect(DeniedEntry::where('sr_code', $user->sr_code)->first()?->flag_reason)
        ->toBe('Expired sticker')
        ->and(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(1);
});

test('a profile qr binds no vehicle when the student has several', function () {
    $user = independenceStudent('23-70010');
    Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => independenceSticker(1),
        'valid_until' => now()->addYear(),
    ]);
    Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => independenceSticker(2),
        'valid_until' => now()->subYear(),
    ]);

    $guard = \App\Models\Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $this->post(route('guard.scan_qr.post'), [
        'qr_code' => Crypt::encryptString(json_encode(['sr_code' => $user->sr_code])),
    ])
        ->assertSessionHas('error', fn ($message) => str_contains($message, 'Scan the QR on the vehicle'));

    // No entry under any vehicle's sticker, and no entitlement refusal —
    // the scan never named a vehicle to judge.
    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(0)
        ->and(DeniedEntry::count())->toBe(0);
});

test('the api verify-qr answers a multi-vehicle profile qr with a distinct reason', function () {
    $user = independenceStudent('23-70011');
    Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => independenceSticker(3),
        'valid_until' => now()->addYear(),
    ]);
    Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => independenceSticker(4),
        'valid_until' => now()->addYear(),
    ]);

    $this->postJson('/api/verify-qr', [
        'qr_code' => Crypt::encryptString(json_encode(['sr_code' => $user->sr_code])),
    ], ['Authorization' => 'Bearer ' . config('app.yolo_api_token')])
        ->assertOk()
        ->assertJsonPath('status', 'DENIED')
        ->assertJsonPath('reason', 'MULTIPLE_VEHICLES');
});

test('the manual sticker box is per vehicle too', function () {
    $user = independenceStudent('23-70002');
    $expired = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => independenceSticker(3),
        'valid_until' => now()->subDay(),
    ]);
    $renewed = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => independenceSticker(4),
        'valid_until' => now()->addYear(),
    ]);

    $guard = \App\Models\Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $this->post(route('guard.scan_qr.post'), ['qr_code' => $renewed->sticker_number]);

    expect(EntryRecord::where('sr_code', $user->sr_code)->count())->toBe(1)
        ->and(DeniedEntry::count())->toBe(0);

    // And typing the expired one still says so.
    $this->post(route('guard.scan_qr.post'), ['qr_code' => $expired->sticker_number]);

    expect(DeniedEntry::first()?->flag_reason)->toBe('Expired sticker');
});

test('the kiosk online verify answers for the scanned vehicle, not the account', function () {
    $user = independenceStudent('23-70003');
    $renewed = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => independenceSticker(5),
        'valid_until' => now()->addYear(),
    ]);

    $qr = Crypt::encryptString($user->sr_code . '|' . $renewed->sticker_number);

    $this->postJson('/api/verify-qr?token=' . config('app.yolo_api_token'), ['qr_code' => $qr])
        ->assertOk()
        ->assertJsonPath('status', 'GRANTED')
        ->assertJsonPath('registration_status', 'ACTIVE');

    expect(DeniedEntry::count())->toBe(0);
});

test('the guard card carries the multiple entry mark on a rapid re-entry', function () {
    $user = independenceStudent('23-70012');
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => independenceSticker(6),
        'valid_until' => now()->addYear(),
    ]);

    $guard = \App\Models\Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $qr = Crypt::encryptString($user->sr_code . '|' . $vehicle->sticker_number);

    // First entry: granted, and the card says nothing — there is no
    // earlier scan for the flag to come from.
    $this->post(route('guard.scan_qr.post'), ['qr_code' => $qr], ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()
        ->assertJsonPath('status', 'GRANTED')
        ->assertJsonPath('flag_reason', null);

    // Seconds later: the gate still opens (the vehicle is physically
    // there), but the guard's card now carries the same mark the entry
    // row was written with — not a fact only the records page knows.
    $this->post(route('guard.scan_qr.post'), ['qr_code' => $qr], ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()
        ->assertJsonPath('status', 'GRANTED')
        ->assertJsonPath('flag_reason', 'Multiple Entry');
});

test('the kiosk verify answer carries the same mark for its display', function () {
    $user = independenceStudent('23-70013');
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => independenceSticker(7),
        'valid_until' => now()->addYear(),
    ]);

    $qr = Crypt::encryptString($user->sr_code . '|' . $vehicle->sticker_number);

    $this->postJson('/api/verify-qr?token=' . config('app.yolo_api_token'), ['qr_code' => $qr])
        ->assertOk()
        ->assertJsonPath('status', 'GRANTED')
        ->assertJsonPath('flag_reason', null);

    $this->postJson('/api/verify-qr?token=' . config('app.yolo_api_token'), ['qr_code' => $qr])
        ->assertOk()
        ->assertJsonPath('status', 'GRANTED')
        ->assertJsonPath('flag_reason', 'Multiple Entry');
});

test('an expired sticker at the kiosk is reported as one and written down', function () {
    $user = User::factory()->create([
        'sr_code' => '23-70004',
        'name' => 'Lapsed Sticker',
        'expiration_date' => now()->addYear(),  // account fine — only the sticker lapsed
    ]);
    $lapsed = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => independenceSticker(6),
        'valid_until' => now()->subDay(),
    ]);

    $qr = Crypt::encryptString($user->sr_code . '|' . $lapsed->sticker_number);

    // The Pi shuts the gate on this badge; the refusal itself must survive
    // the gate too, the way coding day's already does.
    $this->postJson('/api/verify-qr?token=' . config('app.yolo_api_token'), ['qr_code' => $qr])
        ->assertOk()
        ->assertJsonPath('status', 'GRANTED')
        ->assertJsonPath('registration_status', 'EXPIRED REGISTRATION');

    expect(DeniedEntry::where('sr_code', $user->sr_code)->first()?->flag_reason)
        ->toBe(DeniedScan::EXPIRED_STICKER);
});

test('two vehicles entering minutes apart are not multiple entry', function () {
    $user = independenceStudent('23-70005');
    $first = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => independenceSticker(7),
        'valid_until' => now()->addYear(),
    ]);
    $second = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => independenceSticker(8),
        'valid_until' => now()->addYear(),
    ]);

    $guard = \App\Models\Guard::factory()->create();
    $this->actingAs($guard, 'guard');

    $scan = function (Vehicle $vehicle) use ($user, $guard) {
        $this->actingAs($guard, 'guard');
        $this->post(route('guard.scan_qr.post'), [
            'qr_code' => Crypt::encryptString($user->sr_code . '|' . $vehicle->sticker_number),
        ]);
    };

    // Vehicle 1 through, then vehicle 2 moments later: separate fates, so
    // the second entry is ordinary — not "the student entered twice".
    $scan($first);
    $scan($second);

    $records = EntryRecord::where('sr_code', $user->sr_code)->orderBy('id')->get();
    expect($records)->toHaveCount(2)
        ->and($records[0]->flag_reason)->toBeNull()
        ->and($records[1]->flag_reason)->toBeNull()
        ->and($records[1]->sticker_no)->toBe($second->sticker_number);

    // And the rule still sees the same vehicle coming back inside the window.
    $scan($first);

    expect(EntryRecord::where('sr_code', $user->sr_code)->orderBy('id')->get()[2]->flag_reason)
        ->toBe('Multiple Entry');
});

test('offline uploads flag per vehicle as well', function () {
    $user = independenceStudent('23-70006');
    Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => independenceSticker(9),
        'valid_until' => now()->addYear(),
    ]);
    Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => independenceSticker(0),
        'valid_until' => now()->addYear(),
    ]);

    $base = [
        'sr_code' => $user->sr_code,
        'full_name' => $user->name,
        'department' => 'CICS',
        'vehicle_type' => 'Car',
        'sticker_validity' => 'Valid',
        'scanned_at' => now()->subMinutes(5)->format('Y-m-d\TH:i:sP'),
    ];

    // The kiosk pushed two vehicles of this student five minutes apart (they
    // drive both through the gate side by side) — the server must not paint
    // the second one as a rapid re-entry of the first.
    $this->postJson('/api/sync/entries?token=' . config('app.yolo_api_token'), [
        'entries' => [
            array_merge($base, ['client_id' => 'C-IND-1', 'sticker_no' => independenceSticker(9)]),
            array_merge($base, ['client_id' => 'C-IND-2', 'sticker_no' => independenceSticker(0)]),
        ],
    ])->assertOk();

    $records = EntryRecord::where('sr_code', $user->sr_code)->orderBy('id')->get();
    expect($records)->toHaveCount(2)
        ->and($records[0]->flag_reason)->toBeNull()
        ->and($records[1]->flag_reason)->toBeNull();
});
