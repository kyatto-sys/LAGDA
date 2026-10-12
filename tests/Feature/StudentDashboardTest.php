<?php

use App\Models\EntryLog;
use App\Models\Guard;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Crypt;

// REGRESSION: a student with an additional vehicle used to see the wrong
// sticker on the newer vehicle's entries in the dashboard's recent entry
// logs. The view read the log's `vehicle` relation — a HasOneThrough that
// always returns the student's FIRST vehicle. The fix saves the scanned
// sticker on the entry_logs row itself; the view prefers it and only falls
// back to the relation for rows written before the fix.

test('student dashboard shows the scanned vehicle sticker on recent entry logs', function () {
    $user = User::factory()->create(['sr_code' => '23-77777', 'name' => 'Maria Clara']);
    $first = Vehicle::factory()->create(['user_id' => $user->id, 'sticker_number' => 'S26-101']);
    $second = Vehicle::factory()->create(['user_id' => $user->id, 'sticker_number' => 'S26-102']);
    $guard = Guard::factory()->create();

    // Scan the SECOND (additional) vehicle's QR as the guard.
    $qr = Crypt::encryptString($user->sr_code . '|' . $second->sticker_number);
    $this->actingAs($guard, 'guard')
        ->postJson(route('guard.scan_qr.post'), ['qr_code' => $qr])
        ->assertOk();

    // The log row itself must carry the scanned vehicle's sticker.
    $log = EntryLog::where('sr_code', $user->sr_code)->first();
    expect($log->sticker_number)->toBe('S26-102');

    // And the first row of the dashboard's recent entry logs table must show
    // that same sticker — not the first vehicle's.
    $response = $this->actingAs($user)->get('/dashboard');
    $response->assertOk();
    $html = $response->getContent();
    $logsTable = \Illuminate\Support\Str::between($html, '<table class="logs-table">', '</table>');
    $firstRow = \Illuminate\Support\Str::between($logsTable, '<tbody>', '</tr>');
    expect($firstRow)->toContain('S26-102');
    expect($firstRow)->not->toContain('S26-101');
});
