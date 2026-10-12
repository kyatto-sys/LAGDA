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
