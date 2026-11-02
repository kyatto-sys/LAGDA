<?php

use App\Models\EntryRecord;
use App\Models\Guard;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Crypt;

beforeEach(function () {
    // A Saturday. CodingDay bans weekdays by the sticker's last digit — the
    // S26-101/102/201/202 below are Friday stickers — so the real clock
    // denied every scan here on a Friday. Pinned, the file answers the same
    // whichever day the suite runs.
    \Carbon\Carbon::setTestNow('2026-10-17 09:00:00');
});

afterEach(function () {
    \Carbon\Carbon::setTestNow();
});

// CENTRALIZED: the student dashboard reads the same "logged entry records"
// table (entry_records) as the admin Manage Records page, so the Recent Entry
// Logs can never drift from what the admin sees — same sticker, same
// vehicle type, same dates. The scanned vehicle is identified by the
// student's own record row, never by the HasOneThrough relation (which
// always returned the student's FIRST vehicle).

test('student dashboard recent entry logs match the admin records', function () {
    $user = User::factory()->create(['sr_code' => '23-77777', 'name' => 'Maria Clara']);
    $first = Vehicle::factory()->create(['user_id' => $user->id, 'sticker_number' => 'S26-101', 'vehicle_type' => 'Car']);
    $second = Vehicle::factory()->create(['user_id' => $user->id, 'sticker_number' => 'S26-102', 'vehicle_type' => 'Motorcycle']);
    $guard = Guard::factory()->create();

    // Scan the SECOND (additional) vehicle's QR as the guard.
    $qr = Crypt::encryptString($user->sr_code . '|' . $second->sticker_number);
    $this->actingAs($guard, 'guard')
        ->postJson(route('guard.scan_qr.post'), ['qr_code' => $qr])
        ->assertOk();

    // The shared records table carries the scanned vehicle's sticker AND type.
    $record = EntryRecord::where('sr_code', $user->sr_code)->first();
    expect($record->sticker_no)->toBe('S26-102');
    expect($record->vehicle_type)->toBe('Motorcycle');

    // And the dashboard's first recent-entry row shows exactly those values.
    $response = $this->actingAs($user)->get('/dashboard');
    $response->assertOk();
    $html = $response->getContent();
    $logsTable = \Illuminate\Support\Str::between($html, '<table class="logs-table">', '</table>');
    $firstRow = \Illuminate\Support\Str::between($logsTable, '<tbody>', '</tr>');
    expect($firstRow)->toContain('S26-102');
    expect($firstRow)->toContain('Motorcycle');
    expect($firstRow)->not->toContain('S26-101');
    expect($firstRow)->not->toContain('Car<');
});

test('student dashboard shows the first vehicle sticker when only one vehicle was scanned', function () {
    $user = User::factory()->create(['sr_code' => '23-88888', 'name' => 'Juan Uno']);
    $first = Vehicle::factory()->create(['user_id' => $user->id, 'sticker_number' => 'S26-201', 'vehicle_type' => 'Car']);
    $second = Vehicle::factory()->create(['user_id' => $user->id, 'sticker_number' => 'S26-202', 'vehicle_type' => 'Motorcycle']);
    $guard = Guard::factory()->create();

    // Scan only the FIRST vehicle.
    $qr = Crypt::encryptString($user->sr_code . '|' . $first->sticker_number);
    $this->actingAs($guard, 'guard')
        ->postJson(route('guard.scan_qr.post'), ['qr_code' => $qr])
        ->assertOk();

    // The shared record row carries the first vehicle's sticker and type.
    $record = EntryRecord::where('sr_code', $user->sr_code)->first();
    expect($record->sticker_no)->toBe('S26-201');
    expect($record->vehicle_type)->toBe('Car');

    $response = $this->actingAs($user)->get('/dashboard');
    $response->assertOk();
    $html = $response->getContent();
    $logsTable = \Illuminate\Support\Str::between($html, '<table class="logs-table">', '</table>');
    $firstRow = \Illuminate\Support\Str::between($logsTable, '<tbody>', '</tr>');
    expect($firstRow)->toContain('S26-201');
    expect($firstRow)->toContain('Car');
    expect($firstRow)->not->toContain('S26-202');
});

// THE LAST ENTRY FOLLOWS THE VEHICLE ON SCREEN.
//
// The selector switches between the student's vehicles WITHOUT reloading, so
// every vehicle has to carry its own last entry. The box used to be filled
// once, from the newest row across every vehicle, so choosing vehicle 2 kept
// showing vehicle 1's log — the two vehicles happened to enter on different
// days here so the wrong answer is unmistakable.
test('last entry follows the selected vehicle, not the newest across all of them', function () {
    $user = User::factory()->create(['sr_code' => '23-99999', 'name' => 'Jannice Datingaling']);
    Vehicle::factory()->create(['user_id' => $user->id, 'sticker_number' => 'S26-301', 'vehicle_type' => 'Car']);
    Vehicle::factory()->create(['user_id' => $user->id, 'sticker_number' => 'S26-302', 'vehicle_type' => 'Motorcycle']);

    EntryRecord::create([
        'sr_code' => $user->sr_code,
        'full_name' => $user->name,
        'dept' => 'CICS',
        'vehicle_type' => 'Car',
        'entry_date' => '2026-10-11',
        'entry_time' => '14:20:41',
        'sticker_no' => 'S26-301',
        'sticker_validity' => 'October 03, 2027',
    ]);
    // The SECOND vehicle entered LAST, so the newest row overall belongs to
    // it — which is exactly the row the box used to show for vehicle 1.
    EntryRecord::create([
        'sr_code' => $user->sr_code,
        'full_name' => $user->name,
        'dept' => 'CICS',
        'vehicle_type' => 'Motorcycle',
        'entry_date' => '2026-10-12',
        'entry_time' => '21:21:40',
        'sticker_no' => 'S26-302',
        'sticker_validity' => 'October 03, 2027',
    ]);

    $html = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();

    // The page OPENS on vehicle 1, so the box shows VEHICLE 1's entry.
    $box = \Illuminate\Support\Str::between($html, 'id="lastEntryDay"', 'id="lastEntryTime"');
    expect($box)->toContain('October 11, 2026');
    expect($box)->not->toContain('October 12');

    // And each vehicle carries its own entry in the JSON, so switching to
    // vehicle 2 rewrites the box to October 12 without a reload.
    expect($html)->toContain('"lastEntry":{"day":"October 11, 2026"');
    expect($html)->toContain('"lastEntry":{"day":"October 12, 2026"');
});

// A vehicle that has never entered says so, instead of borrowing another
// vehicle's log or showing a stale line from the vehicle before it.
test('a vehicle with no entry of its own reports none', function () {
    $user = User::factory()->create(['sr_code' => '23-99998', 'name' => 'Juan Dela Cruz']);
    Vehicle::factory()->create(['user_id' => $user->id, 'sticker_number' => 'S26-401']);
    Vehicle::factory()->create(['user_id' => $user->id, 'sticker_number' => 'S26-402']);

    EntryRecord::create([
        'sr_code' => $user->sr_code,
        'full_name' => $user->name,
        'dept' => 'CICS',
        'vehicle_type' => 'Car',
        'entry_date' => '2026-10-10',
        'entry_time' => '08:00:00',
        'sticker_no' => 'S26-401',
        'sticker_validity' => 'October 03, 2027',
    ]);

    $html = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();

    // Vehicle 1 has an entry; vehicle 2 has none, and must say so.
    expect($html)->toContain('"lastEntry":{"day":"October 10, 2026"');
    expect($html)->toContain('"sticker":"S26-402"');
    expect(\Illuminate\Support\Str::contains($html, '"sticker":"S26-402","plate"'))->toBeTrue();
    expect($html)->toContain('"lastEntry":null');
});

// The right column is not a snapshot of vehicle 1: the validity box wears
// ids the vehicle switcher rewrites, and each vehicle carries its own
// status and validity in the JSON. (The old JS hunted for
// ".info-box:first-child", which matches nothing beside the SR-code box —
// so the box went on showing vehicle 1 for every vehicle.)
test('the registration validity box follows the selected vehicle', function () {
    $user = User::factory()->create(['sr_code' => '23-99997']);
    Vehicle::factory()->create([
        'user_id' => $user->id, 'sticker_number' => 'S26-501',
        'vehicle_type' => 'Motorcycle', 'status' => 'approved',
        'valid_until' => now()->addYear()->toDateString(),
    ]);
    Vehicle::factory()->create([
        'user_id' => $user->id, 'sticker_number' => 'S26-502',
        'vehicle_type' => 'Car', 'status' => 'pending',
        'valid_until' => null,
    ]);

    $html = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();

    // The box is addressable by id — that is what the switcher rewrites.
    expect($html)->toContain('id="regValidityStatus"');
    expect($html)->toContain('id="regValidUntil"');
    // And both vehicles carry their own status and validity in the JSON.
    expect($html)->toContain('"effective_status":"approved"');
    expect($html)->toContain('"effective_status":"pending"');
});

// My Vehicle wears the same ids. Its switcher used to hunt for
// ".info-box:first-child", which never matches (the sticker box is this
// column's first child), so the box kept showing vehicle 1 — an expired
// vehicle still read "Registered" with its sibling's date.
test('the my vehicle and renewal validity boxes follow the selected vehicle', function () {
    $user = User::factory()->create(['sr_code' => '23-99998']);
    Vehicle::factory()->create([
        'user_id' => $user->id, 'sticker_number' => 'S26-014',
        'status' => 'approved', 'valid_until' => '2027-10-20',
    ]);
    Vehicle::factory()->create([
        'user_id' => $user->id, 'sticker_number' => 'S26-010',
        'status' => 'approved', 'valid_until' => '2026-10-03', // already past
    ]);

    foreach (['/my-vehicle', '/renewal'] as $page) {
        $html = $this->actingAs($user)->get($page)->assertOk()->getContent();

        // The box is addressable by id — that is what the switcher rewrites.
        expect($html)->toContain('id="regValidityStatus"');
        expect($html)->toContain('id="regValidUntil"');
        expect($html)->toContain("document.getElementById('regValidityStatus')");
        // Each vehicle carries its own status and validity in the JSON: the
        // expired one says so, and that is what the box must show once picked.
        expect($html)->toContain('"effective_status":"approved"');
        expect($html)->toContain('"effective_status":"expired"');
        expect($html)->toContain('"valid":"October 20, 2027"');
        expect($html)->toContain('"valid":"October 03, 2026"');
    }
});

// THE TWO SMALL FILTERS IN THE LOGS HEADER actually filter — the box matches
// what a row shows, the chip picks exactly one day, and neither can reach
// another student's logs. The header keeps its box through an in-place search,
// so the controls live OUTSIDE the swapped region and are asserted on the
// unfiltered page load.
test('entry logs can be searched and filtered by date from the logs header', function () {
    $user = User::factory()->create(['sr_code' => '23-55555', 'name' => 'Filter Tester']);
    Vehicle::factory()->create(['user_id' => $user->id, 'sticker_number' => 'S26-501', 'vehicle_type' => 'Car']);

    foreach ([['2026-10-10', 'Car'], ['2026-10-12', 'Car']] as [$day, $type]) {
        EntryRecord::create([
            'sr_code' => $user->sr_code,
            'full_name' => $user->name,
            'dept' => 'CICS',
            'vehicle_type' => $type,
            'entry_date' => $day,
            'entry_time' => '08:00:00',
            'sticker_no' => 'S26-501',
            'sticker_validity' => 'October 03, 2027',
        ]);
    }

    // ANOTHER student carrying the SAME sticker, so a filter that leaked past
    // the sr_code scope would put this "Truck" row on the page.
    User::factory()->create(['sr_code' => '23-44444', 'name' => 'Someone Else']);
    EntryRecord::create([
        'sr_code' => '23-44444',
        'full_name' => 'Someone Else',
        'dept' => 'CABE',
        'vehicle_type' => 'Truck',
        'entry_date' => '2026-10-13',
        'entry_time' => '09:00:00',
        'sticker_no' => 'S26-501',
        'sticker_validity' => 'October 03, 2027',
    ]);

    $logs = fn (string $query = '') => \Illuminate\Support\Str::between(
        $this->actingAs($user)->get('/dashboard' . $query)->assertOk()->getContent(),
        '<table class="logs-table">',
        '</table>'
    );

    // Unfiltered: both of this student's days, and the other student's row
    // nowhere on the page.
    $all = $logs();
    expect($all)->toContain('October 10, 2026');
    expect($all)->toContain('October 12, 2026');
    expect($all)->not->toContain('Truck');

    // Both controls live in the header — outside the table — on every load.
    $page = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();
    expect($page)->toContain('name="search"');
    expect($page)->toContain('name="date"');

    // The box narrows to matching rows only — still never past sr_code.
    $found = $logs('?search=S26-501');
    expect($found)->toContain('October 10, 2026');
    expect($found)->toContain('October 12, 2026');
    expect($found)->not->toContain('Truck');

    // The chip picks exactly that one day.
    $day = $logs('?date=2026-10-12');
    expect($day)->toContain('October 12, 2026');
    expect($day)->not->toContain('October 10, 2026');

    // A nonsense date is ignored rather than crashing the dashboard.
    expect($logs('?date=not-a-date'))->toContain('October 10, 2026');
});
