<?php

use App\Models\EntryRecord;
use App\Models\Guard;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Crypt;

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
