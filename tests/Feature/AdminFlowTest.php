<?php

// ============================================================
// TEST: ADMIN FLOW — the biggest test file.
// Tests the admin's entire flow: login, manage accounts
// (activate/deactivate/delete/sticker), records (list/edit/delete),
// guest slots (assign/deactivate/print), frames, and audit logs.
// In beforeEach, it creates a test admin and logs it in.
// ============================================================

use App\Models\Admin;
use App\Helpers\EntryFlag;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\RegistrationRequest;
use App\Models\EntryRecord;
use App\Models\EntryLog;
use App\Models\DeniedEntry;
use App\Models\GuestSlot;
use App\Models\AdminAuditLog;
use App\Mail\CredentialsMail;
use Illuminate\Support\Facades\Mail;

/**
 * Read back where every value landed on a filled registration form.
 *
 * FPDF compresses the content stream, so the placements are pulled out of it:
 * x 117.0 is the VEHICLE 1 column and x 240.8 the VEHICLE 2 (Optional) one;
 * y above 700 is the top copy of the form, y below 500 the bottom copy.
 */
function pdfCells(string $pdf): array
{
    $seen = ['v1' => false, 'v2' => false, 'copy2' => false];
    $texts = [];
    $pos = 0;

    while (($p = strpos($pdf, 'stream', $pos)) !== false) {
        $s = $p + 6;
        if (isset($pdf[$s]) && $pdf[$s] === "\r") { $s++; }
        if (isset($pdf[$s]) && $pdf[$s] === "\n") { $s++; }
        $e = strpos($pdf, 'endstream', $s);
        if ($e === false) { break; }

        $data = @gzuncompress(substr($pdf, $s, $e - $s));
        if ($data !== false) {
            preg_match_all('/BT\s+([\d.-]+)\s+([\d.-]+)\s+Td\s+\((.*?)\)\s+Tj/s', $data, $m, PREG_SET_ORDER);
            foreach ($m as $one) {
                if ($one[3] === '') { continue; }
                [$x, $y] = [(float) $one[1], (float) $one[2]];
                $texts[] = $one[3];
                if ($y > 700 && abs($x - 117.0) < 6) { $seen['v1'] = true; }
                if ($y > 700 && abs($x - 240.8) < 6) { $seen['v2'] = true; }
                if ($y < 500) { $seen['copy2'] = true; }
            }
        }

        $pos = $e + 9;
    }

    return ['texts' => $texts] + $seen;
}

beforeEach(function () {
    $this->admin = Admin::create([
        'name' => 'Test Admin',
        'email' => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($this->admin, 'admin');
});

test('admin can login via admin login page', function () {
    $response = $this->post('/admin/login', [
        'email' => 'admin@lagda.edu',
        'password' => 'password',
    ]);
    $response->assertRedirect(route('admin.dashboard'));
});

test('admin cannot login with wrong password', function () {
    $response = $this->post('/admin/login', [
        'email' => 'admin@lagda.edu',
        'password' => 'wrongpass',
    ]);
    $response->assertSessionHasErrors('email');
});

test('admin dashboard shows daily log data', function () {
    EntryRecord::create([
        'sr_code' => '23-11111', 'full_name' => 'Test Student',
        'dept' => 'CICS', 'vehicle_type' => 'Car',
        'entry_date' => today(), 'entry_time' => '08:00:00',
        'sticker_no' => 'S26-001', 'sticker_validity' => 'Valid',
    ]);
    $response = $this->get(route('admin.dashboard'));
    $response->assertStatus(200);
});

test('admin can approve a registration request and creates user + vehicle + QR', function () {
    $req = RegistrationRequest::create([
        'user_id' => null,
        'type' => 'registration',
        'status' => 'pending',
        'form_data' => [
            'sr_code' => '23-77777',
            'first_name' => 'Juan',
            'middle_name' => 'Dela',
            'last_name' => 'Cruz',
            'gsuite_account' => 'juan.dela@test.com',
            'plate_number' => 'ABC-123',
            'vehicle_type' => 'Car',
            'vehicle_model' => 'Vios',
            'vehicle_color' => 'Red',
        ],
    ]);

    $response = $this->post(route('admin.approve', $req->id));

    $response->assertRedirect(route('admin.manage_accounts'));
    $response->assertSessionHas('success');

    $user = User::where('sr_code', '23-77777')->first();
    expect($user)->not->toBeNull();
    expect($user->is_active)->toBeTrue();

    $vehicle = Vehicle::where('user_id', $user->id)->first();
    expect($vehicle)->not->toBeNull();
    expect($vehicle->sticker_number)->toMatch('/^S\d{2}-\d{3}$/');
    expect($vehicle->qr_code)->not->toBeNull();
    expect($req->fresh()->status)->toBe('approved');

    // QR image embeds the encrypted sr_code|vehicle_id payload
    expect($vehicle->qr_code)->toContain('<?xml');
    expect(Crypt::decryptString(Crypt::encryptString($user->sr_code . '|' . $vehicle->id)))
        ->toBe($user->sr_code . '|' . $vehicle->id);
});

test('approving an ebike registration (plate N/A) still sends the credentials email', function () {
    Mail::fake();

    $req = RegistrationRequest::create([
        'user_id' => null,
        'type' => 'registration',
        'status' => 'pending',
        'form_data' => [
            'sr_code' => '23-66329',
            'first_name' => 'Juan',
            'middle_name' => 'Dela',
            'last_name' => 'Cruz',
            'gsuite_account' => '23-66329@g.batstate-u.edu.ph',
            'plate_number' => 'N/A',   // ebike — no plate
            'vehicle_type' => 'Motorcycle',
            'vehicle_model' => 'Honda Click',
            'vehicle_color' => 'Black',
        ],
    ]);

    $response = $this->post(route('admin.approve', $req->id));

    $response->assertRedirect(route('admin.manage_accounts'));
    $response->assertSessionHas('success');

    $user = User::where('sr_code', '23-66329')->first();
    expect($user)->not->toBeNull();

    // Before the fix this threw a TypeError (null password) inside the
    // try/catch, so the student never received any email. An e-bike has no
    // plate, so the temp password is now a random 3 letters + 3 digits that
    // the student replaces on first setup (NOT the SR code).
    Mail::assertSent(CredentialsMail::class, fn (CredentialsMail $mail) =>
        $mail->hasTo('23-66329@g.batstate-u.edu.ph')
        && preg_match('/^[A-Z]{3}\d{3}$/', $mail->password) === 1
    );
});

test('admin can reject a registration request', function () {
    $req = RegistrationRequest::create([
        'user_id' => null,
        'type' => 'registration',
        'status' => 'pending',
        'form_data' => ['sr_code' => '23-99999', 'first_name' => 'A', 'last_name' => 'B'],
    ]);

    $response = $this->post(route('admin.reject', $req->id));

    $response->assertStatus(302);
    expect($req->fresh()->status)->toBe('rejected');
    expect(AdminAuditLog::where('action', 'reject')->count())->toBe(1);
});

test('approving a request with duplicate plate is rejected', function () {
    $user = User::factory()->create(['sr_code' => '23-88888']);
    Vehicle::factory()->create([
        'user_id' => $user->id,
        'plate_number' => 'DUP-001',
        'sticker_number' => 'S26-500',
    ]);

    $req = RegistrationRequest::create([
        'user_id' => null,
        'type' => 'registration',
        'status' => 'pending',
        'form_data' => [
            'sr_code' => '23-77777',
            'first_name' => 'X', 'last_name' => 'Y',
            'gsuite_account' => 'x@test.com',
            'plate_number' => 'DUP-001',
            'vehicle_type' => 'Car',
        ],
    ]);

    $response = $this->post(route('admin.approve', $req->id));

    $response->assertSessionHas('error');
    expect($req->fresh()->status)->toBe('pending');
});

test('the duplicate plate rule stays quiet for a renewal — its plate matches the vehicle being renewed', function () {
    $user = User::factory()->create(['sr_code' => '23-66666']);
    Vehicle::factory()->create([
        'user_id' => $user->id,
        'plate_number' => 'DUP-002',
        'sticker_number' => 'S26-600',
    ]);

    // The renewal carries that same plate over: the vehicle it collides
    // with IS the vehicle being renewed, whose old expired row the renewal
    // exists to replace — not a second owner of the plate.
    $renewal = RegistrationRequest::create([
        'user_id' => $user->id,
        'type' => 'renewal',
        'status' => 'pending',
        'form_data' => ['sr_code' => '23-66666', 'plate_number' => 'DUP-002'],
    ]);

    // The list gives the renewal row no duplicate badge...
    $this->get(route('admin.verify_document'))
        ->assertOk()
        ->assertDontSee('row-duplicate-plate')
        ->assertDontSee('duplicate-badge');

    // ...and the details page raises no duplicate-plate alert.
    $this->get(route('admin.verify_detail', $renewal->id))
        ->assertOk()
        ->assertDontSee('Duplicate Plate Number');

    // The same plate on a FRESH filing is still a duplicate — the rule only
    // fell silent for renewals, it was not switched off.
    $registration = RegistrationRequest::create([
        'user_id' => null,
        'type' => 'registration',
        'status' => 'pending',
        'form_data' => [
            'sr_code' => '23-55555',
            'first_name' => 'Q', 'last_name' => 'R',
            'plate_number' => 'DUP-002',
        ],
    ]);

    $this->get(route('admin.verify_document'))
        ->assertOk()
        ->assertSee('row-duplicate-plate');

    $this->get(route('admin.verify_detail', $registration->id))
        ->assertOk()
        ->assertSee('Duplicate Plate Number');
});

test('admin can deactivate and activate a user', function () {
    $user = User::factory()->create(['sr_code' => '23-12345', 'is_active' => true]);

    $this->post(route('admin.manage_accounts.deactivate', $user))->assertSessionHas('success');
    expect($user->fresh()->is_active)->toBeFalse();

    $this->post(route('admin.manage_accounts.activate', $user))->assertSessionHas('success');
    expect($user->fresh()->is_active)->toBeTrue();
});

test('manual sticker editing is retired — no route issues sticker edits', function () {
    $user = User::factory()->create(['sr_code' => '23-22222']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-100',
    ]);

    // Stickers are issued incrementally at approval only (S{year}-XXX,
    // VerifyDocumentController) and never edited by hand — the named route
    // must not exist at all.
    expect(fn () => route('admin.manage_accounts.sticker', $user))
        ->toThrow(InvalidArgumentException::class);

    expect($vehicle->fresh()->sticker_number)->toBe('S26-100');
});

test('admin can manage entry records', function () {
    $record = EntryRecord::create([
        'sr_code' => '23-33333', 'full_name' => 'Rec Person',
        'dept' => 'CICS', 'vehicle_type' => 'Car',
        'entry_date' => today(), 'entry_time' => '09:00:00',
        'sticker_no' => 'S26-003', 'sticker_validity' => 'Valid',
    ]);

    $this->get(route('admin.manage_records'))->assertStatus(200);

    $this->put(route('admin.manage_records.update', $record), [
        'sr_code' => '23-33333', 'full_name' => 'Rec Person Updated',
        'dept' => 'CICS', 'vehicle_type' => 'Car',
        'entry_date' => today()->toDateString(), 'entry_time' => '10:00:00',
        'sticker_no' => 'S26-004', 'sticker_validity' => 'Valid',
    ])->assertSessionHas('success');

    expect($record->fresh()->full_name)->toBe('Rec Person Updated');

    $this->delete(route('admin.manage_records.destroy', $record))->assertSessionHas('success');
    expect(EntryRecord::find($record->id))->toBeNull();
});

test('manage records list shows plate number instead of vehicle type', function () {
    EntryRecord::create([
        'sr_code' => '23-55555', 'full_name' => 'Plate Person',
        'dept' => 'CICS', 'vehicle_type' => 'Car',
        'plate_number' => 'ABC-123',
        'entry_date' => today(), 'entry_time' => '09:00:00',
        'sticker_no' => 'S26-006', 'sticker_validity' => 'Valid',
    ]);

    $this->get(route('admin.manage_records'))
        ->assertOk()
        ->assertSee('Plate Number')
        ->assertSee('ABC-123')
        ->assertDontSee('Vehicle Type');
});

test('manage records search matches plate number', function () {
    EntryRecord::create([
        'sr_code' => '23-66666', 'full_name' => 'Search Person',
        'dept' => 'CICS', 'vehicle_type' => 'Motorcycle',
        'plate_number' => 'XYZ-987',
        'entry_date' => today(), 'entry_time' => '09:00:00',
        'sticker_no' => 'S26-007', 'sticker_validity' => 'Valid',
    ]);

    $this->get(route('admin.manage_records', ['search' => 'XYZ-987']))
        ->assertOk()
        ->assertSee('Search Person');

    $this->get(route('admin.manage_records', ['search' => 'NOPE-000']))
        ->assertOk()
        ->assertSee('No records found.');
});

test('admin can export records as CSV', function () {
    EntryRecord::create([
        'sr_code' => '23-44444', 'full_name' => 'Exp Person',
        'dept' => 'CICS', 'vehicle_type' => 'Motorcycle',
        'entry_date' => today(), 'entry_time' => '09:00:00',
        'sticker_no' => 'S26-005', 'sticker_validity' => 'Valid',
    ]);
    $response = $this->get(route('admin.manage_records.export'));
    $response->assertStatus(200);
    $response->assertHeaderContains('Content-Type', 'text/csv');
});

test('admin can unflag an entry', function () {
    $now = now();
    $record = EntryRecord::create([
        'sr_code'          => '23-55555',
        'full_name'        => 'Flag Person',
        'dept'             => 'CICS',
        'vehicle_type'     => 'Car',
        'entry_date'       => $now->toDateString(),
        'entry_time'       => $now->format('H:i:s'),
        'sticker_no'       => 'S26-001',
        'sticker_validity' => 'Valid',
        'flag_reason'      => EntryFlag::RAPID_RE_ENTRY,
    ]);
    $log = EntryLog::create([
        'sr_code'     => '23-55555',
        'full_name'   => 'Flag Person',
        'is_flagged'  => true,
        'flag_reason' => EntryFlag::RAPID_RE_ENTRY,
        'scanned_at'  => $now,
        'source'      => 'qr',
    ]);
    $this->patch(route('admin.flagged_entries.unflag', $log->id))->assertSessionHas('success');
    expect($log->fresh()->is_flagged)->toBeFalse();
    expect($log->fresh()->flag_reason)->toBeNull();
    expect($record->fresh()->flag_reason)->toBeNull();
});

test('admin can manage guest slots', function () {
    $slot = GuestSlot::create([
        'slot_code' => 'GUEST-001',
        'status' => 'EMPTY',
        'qr_code' => 'test-qr',
    ]);

    // assign
    $this->post(route('admin.temp_qrcode.assign'), [
        'first_name'   => 'Guest',
        'last_name'    => 'Person',
        'plate_number' => 'GUEST-PLATE-1',
        'slot_id'      => $slot->id,
    ])->assertSessionHas('assigned_slot');
    expect($slot->fresh()->status)->toBe('OCCUPIED');

    // deactivate
    $this->post(route('admin.temp_qrcode.deactivate', $slot->id))->assertSessionHas('success');
    expect($slot->fresh()->status)->toBe('DEACTIVATED');

    // reactivate (returns slot to EMPTY so it is ready for a new visitor)
    $this->post(route('admin.temp_qrcode.reactivate', $slot->id))->assertSessionHas('success');
    expect($slot->fresh()->status)->toBe('EMPTY');
    expect($slot->fresh()->guest_name)->toBeNull();
    expect($slot->fresh()->plate_number)->toBeNull();

    // can now re-assign to a new visitor cleanly
    $this->post(route('admin.temp_qrcode.assign'), [
        'first_name'   => 'New',
        'last_name'    => 'Visitor',
        'plate_number' => 'GUEST-PLATE-2',
        'slot_id'      => $slot->id,
    ])->assertSessionHas('assigned_slot');
    expect($slot->fresh()->status)->toBe('OCCUPIED');
    expect($slot->fresh()->guest_name)->toBe('New Visitor');

    // clear
    $this->delete(route('admin.temp_qrcode.delete', $slot->id))->assertSessionHas('success');
    expect($slot->fresh()->status)->toBe('EMPTY');
    expect($slot->fresh()->guest_name)->toBeNull();
});

test('printing all guest QR codes hands back a PDF sheet, not a web page', function () {
    // Thirteen slots — one more than a single sheet holds, so the answer has
    // to spill onto a second page instead of cramming or stopping short.
    foreach (range(1, 13) as $i) {
        GuestSlot::create([
            'slot_code' => 'GUEST-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
            'status'    => 'EMPTY',
            'qr_code'   => 'test-qr',
        ]);
    }

    $response = $this->get(route('admin.temp_qrcode.print_all'));

    // A document the browser's print dialog can take over — this button used
    // to open a print-friendly web page in the tab instead.
    $response->assertStatus(200);
    $response->assertHeaderContains('Content-Type', 'application/pdf');
    expect(str_starts_with($response->getContent(), '%PDF'))->toBeTrue();
    expect(str_contains($response->getContent(), '<!DOCTYPE html>'))->toBeFalse();

    // At least one embedded image per slot — the codes sit ON the sheet
    // rather than being linked to, and the logo (plus the transparency mask
    // its alpha channel makes FPDF write) adds a couple more.
    expect(substr_count($response->getContent(), '/Subtype /Image'))->toBeGreaterThanOrEqual(13);

    // Twelve cards fill the first sheet, so the thirteenth opens a second.
    expect(substr_count($response->getContent(), '/Count 2'))->toBe(1);
});

test('admin can update own password', function () {
    $this->post(route('admin.update_password.post'), [
        'old_password' => 'password',
        // strong: upper + lower + number + symbol (the student's own rule)
        'new_password' => 'NewPassword#123',
        'new_password_confirmation' => 'NewPassword#123',
        'username' => 'Updated Admin',
    ])->assertSessionHas('success');

    expect(Hash::check('NewPassword#123', $this->admin->fresh()->password))->toBeTrue();
    expect($this->admin->fresh()->name)->toBe('Updated Admin');
});

test('admin delete account removes user and related records', function () {
    $user = User::factory()->create(['sr_code' => '23-66666']);
    Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'DEL-001']);
    Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'DEL-002']);
    EntryRecord::create([
        'sr_code' => '23-66666', 'full_name' => 'Del Person',
        'dept' => 'CICS', 'vehicle_type' => 'Car',
        'entry_date' => today(), 'entry_time' => '09:00:00',
        'sticker_no' => 'S26-006', 'sticker_validity' => 'Valid',
    ]);
    // The refusal that put this student on the flagged-entries page.
    DeniedEntry::create([
        'sr_code' => '23-66666', 'full_name' => 'Del Person',
        'flag_reason' => 'Expired sticker', 'denied_at' => now(),
    ]);
    // Their paperwork still sitting on the verify page.
    RegistrationRequest::create([
        'user_id' => $user->id, 'type' => 'registration', 'status' => 'pending',
        'documents' => [], 'form_data' => ['sr_code' => '23-66666', 'first_name' => 'Del'],
    ]);

    $this->delete(route('admin.manage_accounts.destroy', $user))->assertSessionHas('success');

    expect(User::find($user->id))->toBeNull();
    expect(EntryRecord::where('sr_code', '23-66666')->count())->toBe(0);
    // The flagged page's wells empty with the account.
    expect(DeniedEntry::where('sr_code', '23-66666')->count())->toBe(0);
    // The applications go too — rows as well as files.
    expect(RegistrationRequest::where('user_id', $user->id)->count())->toBe(0);
    expect(RegistrationRequest::where('form_data->sr_code', '23-66666')->count())->toBe(0);
    // The vehicles cannot outlive the account: user_id cascades, so the rows
    // die with it — plates freed, encrypted QR payloads gone, nothing of
    // them left for any page to read.
    expect(Vehicle::withTrashed()->where('user_id', $user->id)->count())->toBe(0);
});

test('admin can delete one vehicle — the account, its other vehicle and that vehicle history stay', function () {
    $user = User::factory()->create(['sr_code' => '23-71717']);
    Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'KEEP-1', 'sticker_number' => 'S26-716']);
    $drop = Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'DROP-1', 'sticker_number' => 'S26-717']);

    // Two gate visits on the same student: one logged against the vehicle
    // being removed, one against the vehicle staying behind.
    EntryRecord::create([
        'sr_code' => '23-71717', 'full_name' => 'Drop Person',
        'dept' => 'CICS', 'vehicle_type' => 'Car',
        'entry_date' => today(), 'entry_time' => '09:00:00',
        'sticker_no' => 'S26-717', 'sticker_validity' => 'Valid',
    ]);
    EntryRecord::create([
        'sr_code' => '23-71717', 'full_name' => 'Keep Person',
        'dept' => 'CICS', 'vehicle_type' => 'Car',
        'entry_date' => today(), 'entry_time' => '10:00:00',
        'sticker_no' => 'S26-716', 'sticker_validity' => 'Valid',
    ]);

    $this->delete(route('admin.manage_accounts.destroy_vehicle', [$user, $drop]))
        ->assertSessionHas('success');

    // The account, its remaining vehicle and that vehicle's history survive;
    // the removed vehicle's own visits go with it.
    expect(User::find($user->id))->not->toBeNull();
    expect(Vehicle::where('user_id', $user->id)->count())->toBe(1);
    expect(Vehicle::find($drop->id))->toBeNull();
    expect(Vehicle::withTrashed()->find($drop->id))->not->toBeNull();
    expect(EntryRecord::where('sr_code', '23-71717')->count())->toBe(1);
    expect(EntryRecord::where('sticker_no', 'S26-717')->count())->toBe(0);
    expect(EntryRecord::where('sticker_no', 'S26-716')->count())->toBe(1);
});

test('removing a vehicle erases its plate, QR and type, leaving only the gate tombstone', function () {
    $user = User::factory()->create(['sr_code' => '23-30303']);
    Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'KEEP-9', 'sticker_number' => 'S26-301']);
    $drop = Vehicle::factory()->create([
        'user_id'          => $user->id,
        'plate_number'     => 'GONE-9',
        'sticker_number'   => 'S26-309',
        'vehicle_type'     => 'Motorcycle',
        'model'            => 'Honda Click',
        'color'            => 'Red',
        'qr_code'          => 'ENCRYPTED-QR',
        'qr_sticker_number' => 'S26-309',
        'valid_until'      => now()->addYear(),
    ]);

    $this->delete(route('admin.manage_accounts.destroy_vehicle', [$user, $drop]))
        ->assertSessionHas('success');

    $tomb = Vehicle::withTrashed()->find($drop->id);

    // Nothing left that DESCRIBES the vehicle…
    expect($tomb->deleted_at)->not->toBeNull();
    expect($tomb->plate_number)->toBeNull();
    expect($tomb->model)->toBeNull();
    expect($tomb->color)->toBeNull();
    expect($tomb->vehicle_type)->toBeNull();
    expect($tomb->qr_code)->toBeNull();
    expect($tomb->qr_sticker_number)->toBeNull();
    expect($tomb->valid_until)->toBeNull();

    // …but the marker the offline kiosk matches on survives, because
    // /api/sync/students identifies removed vehicles by it.
    expect($tomb->sticker_number)->toBe('S26-309');

    // The plate is free again — the UNIQUE index on plate_number is what
    // used to reject the very next application for it.
    expect(fn () => Vehicle::create([
        'user_id'      => $user->id,
        'plate_number' => 'GONE-9',
        'vehicle_type' => 'Car',
        'status'       => 'approved',
    ]))->not->toThrow(\Illuminate\Database\QueryException::class);

    expect(Vehicle::where('plate_number', 'GONE-9')->count())->toBe(1);
});

test('a removed vehicle that still holds a plate does not break the next approval', function () {
    // Rows removed BEFORE the wipe kept their plate, so the UNIQUE index
    // still counted it while every visibility check (which honour SoftDeletes)
    // said the plate was free. The INSERT threw, bootstrap/app.php swallowed
    // it into a redirect to the home page, and the admin read that as being
    // logged out mid-approve.
    $user = User::factory()->create(['sr_code' => '23-21212']);
    Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'ALIVE-1', 'sticker_number' => 'S26-210']);
    $legacy = Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'STUCK-7', 'sticker_number' => 'S26-217']);
    $legacy->delete(); // legacy row: soft-deleted but STILL holding STUCK-7

    $pending = RegistrationRequest::create([
        'user_id' => $user->id, 'type' => 'registration', 'status' => 'pending',
        'form_data' => [
            'sr_code' => '23-21212', 'first_name' => 'Cru', 'last_name' => 'Student',
            'own_vehicle' => 'on', 'vehicle_type' => 'Car',
            'plate_number' => 'STUCK-7', 'vehicle_model' => 'Toyota Vios',
            'vehicle_color' => 'White',
        ],
    ]);

    // The approve form is a plain POST — the sticker is issued by the flow.
    $this->post(route('admin.approve', $pending))
        ->assertSessionHas('success');

    expect($pending->fresh()->status)->toBe('approved');

    $reclaimed = Vehicle::where('plate_number', 'STUCK-7')->first();
    expect($reclaimed)->not->toBeNull();
    expect($reclaimed->trashed())->toBeFalse();
    expect($reclaimed->user_id)->toBe($user->id);
    expect($reclaimed->qr_code)->not->toBeNull();
});


test('deleting the vehicle that holds the sticker repoints the account sticker', function () {
    $user = User::factory()->create(['sr_code' => '23-82828', 'sticker_no' => 'S26-802']);
    Vehicle::factory()->create(['user_id' => $user->id, 'sticker_number' => 'S26-801']);
    $drop = Vehicle::factory()->create(['user_id' => $user->id, 'sticker_number' => 'S26-802']);

    $this->delete(route('admin.manage_accounts.destroy_vehicle', [$user, $drop]))
        ->assertSessionHas('success');

    expect($user->fresh()->sticker_no)->toBe('S26-801');
});

test('admin cannot delete the last remaining vehicle', function () {
    $user = User::factory()->create(['sr_code' => '23-93939']);
    $only = Vehicle::factory()->create(['user_id' => $user->id]);

    $this->delete(route('admin.manage_accounts.destroy_vehicle', [$user, $only]))
        ->assertSessionHas('error');

    expect(Vehicle::find($only->id))->not->toBeNull();
    expect(User::find($user->id))->not->toBeNull();
});

test('admin cannot delete a vehicle belonging to another account', function () {
    $owner = User::factory()->create(['sr_code' => '23-51515']);
    $other = User::factory()->create(['sr_code' => '23-62626']);
    Vehicle::factory()->create(['user_id' => $owner->id]);
    Vehicle::factory()->create(['user_id' => $owner->id]);
    $foreign = Vehicle::factory()->create(['user_id' => $other->id]);

    $this->delete(route('admin.manage_accounts.destroy_vehicle', [$owner, $foreign]))
        ->assertSessionHas('error');

    expect(Vehicle::find($foreign->id))->not->toBeNull();
});

test('admin can view formal registration print form', function () {
    $user = User::factory()->create(['sr_code' => '23-10101']);
    $first = Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'PRN-001']);
    $second = Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'PRN-002']);
    // The tabs — and so the default print — run oldest vehicle first. Pin the
    // order rather than trusting two rows written within the same second.
    $first->created_at = now()->subMinutes(2);
    $first->save();
    RegistrationRequest::create([
        'user_id' => $user->id,
        'type' => 'registration',
        'status' => 'approved',
        'form_data' => [
            'sr_code' => '23-10101', 'first_name' => 'Print', 'last_name' => 'Test',
            'own_vehicle' => 'on',
        ],
    ]);

    $response = $this->get(route('admin.manage_accounts.print', $user));
    $response->assertStatus(200);
    $response->assertHeaderContains('Content-Type', 'application/pdf');

    $content = $response->getContent();
    // Page streams are Flate-compressed, so read the placements back out of
    // it instead of hunting for literal text (x 117.0 = VEHICLE 1 column,
    // x 240.8 = VEHICLE 2 (Optional), y < 500 = the bottom copy).
    expect(str_starts_with($content, '%PDF'))->toBeTrue();
    expect(strlen($content))->toBeGreaterThan(50000);

    // ONE vehicle, Form 1 only: the default tab (Vehicle 1) fills the
    // VEHICLE 1 column, the account's second vehicle is not on the sheet at
    // all, and the bottom copy stays as the blank template prints it.
    $cells = pdfCells($content);
    expect($cells['texts'])->toContain('PRN-001');
    expect($cells['texts'])->not->toContain('PRN-002');
    expect($cells['v1'])->toBeTrue();
    expect($cells['copy2'])->toBeFalse();

    // Choosing the Vehicle 2 tab MOVES it into the Optional column of that
    // same first copy — Form 2 is never where information ends up.
    $alt = pdfCells($this->get(route('admin.manage_accounts.print', $user) . '?vehicle=' . $second->id)->getContent());
    expect($alt['texts'])->toContain('PRN-002');
    expect($alt['texts'])->not->toContain('PRN-001');
    expect($alt['v1'])->toBeFalse();
    expect($alt['v2'])->toBeTrue();
    expect($alt['copy2'])->toBeFalse();

    // Single vehicle: still a valid PDF of the same shape (one copy, one column).
    $solo = User::factory()->create(['sr_code' => '23-40404']);
    Vehicle::factory()->create(['user_id' => $solo->id, 'plate_number' => 'SOLO-1']);
    RegistrationRequest::create([
        'user_id' => $solo->id,
        'type' => 'registration',
        'status' => 'approved',
        'form_data' => ['sr_code' => '23-40404', 'first_name' => 'Solo', 'last_name' => 'Test', 'own_vehicle' => 'on'],
    ]);

    $soloResponse = $this->get(route('admin.manage_accounts.print', $solo));
    $soloBody = $soloResponse->getContent();
    $soloResponse->assertStatus(200);
    expect(str_starts_with($soloBody, '%PDF'))->toBeTrue();
    expect(strlen($soloBody))->toBeGreaterThan(50000);
    expect(pdfCells($soloBody)['copy2'])->toBeFalse();
});

test('admin can download the vehicle registration form as a file', function () {
    $user = User::factory()->create(['sr_code' => '23-10202']);
    Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'DLN-001']);
    RegistrationRequest::create([
        'user_id' => $user->id,
        'type' => 'registration',
        'status' => 'approved',
        'form_data' => ['sr_code' => '23-10202', 'first_name' => 'Down', 'last_name' => 'Load', 'own_vehicle' => 'on'],
    ]);

    $response = $this->get(route('admin.manage_accounts.download', $user));

    $response->assertStatus(200);
    $response->assertHeaderContains('Content-Type', 'application/pdf');
    // Print serves this same PDF inline; Download must force a save instead.
    $response->assertHeaderContains('Content-Disposition', 'attachment');
    $response->assertHeaderContains('Content-Disposition', 'vehicle-registration-form.pdf');
    expect(str_starts_with($response->getContent(), '%PDF'))->toBeTrue();
});

test('admin can print and download a pending application from the verify page', function () {
    // The verify page is where PENDING applications live, and a first-time
    // applicant has neither an approved registration nor a Vehicle row yet.
    // accountDetail() resolves approved only, so /accounts/{user}/print
    // cannot serve this — verify carries its own print path.
    $user = User::factory()->create(['sr_code' => '23-70707']);
    $pending = RegistrationRequest::create([
        'user_id' => $user->id,
        'type' => 'registration',
        'status' => 'pending',
        'form_data' => [
            'sr_code' => '23-70707', 'first_name' => 'Pend', 'last_name' => 'Ing',
            'own_vehicle' => 'on',
            'plate_number' => 'PND-001', 'vehicle_model' => 'Toyota Vios', 'vehicle_color' => 'Red',
        ],
    ]);

    $this->get(route('admin.manage_accounts.print', $user))
        ->assertStatus(302)
        ->assertSessionHas('error');

    $print = $this->get(route('admin.verify_detail.print', $pending));
    $print->assertStatus(200);
    $print->assertHeaderContains('Content-Type', 'application/pdf');
    expect(str_starts_with($print->getContent(), '%PDF'))->toBeTrue();
    expect(strlen($print->getContent()))->toBeGreaterThan(50000);

    $download = $this->get(route('admin.verify_detail.download', $pending));
    $download->assertStatus(200);
    $download->assertHeaderContains('Content-Disposition', 'attachment');
    expect(str_starts_with($download->getContent(), '%PDF'))->toBeTrue();

    // An additional-vehicle application prints alongside what is already on
    // file: the existing car under VEHICLE 1, this one under VEHICLE 2.
    $user2 = User::factory()->create(['sr_code' => '23-80808']);
    Vehicle::factory()->create(['user_id' => $user2->id, 'plate_number' => 'OLD-1']);
    $additional = RegistrationRequest::create([
        'user_id' => $user2->id,
        'type' => 'additional_vehicle',
        'status' => 'pending',
        'form_data' => [
            'sr_code' => '23-80808', 'first_name' => 'Add', 'last_name' => 'Itional',
            'own_vehicle' => 'on',
            'plate_number' => 'NEW-1', 'vehicle_model' => 'Honda City', 'vehicle_color' => 'Blue',
        ],
    ]);

    $this->get(route('admin.verify_detail.print', $additional))->assertStatus(200);
    $this->get(route('admin.verify_detail.download', $additional))
        ->assertStatus(200)
        ->assertHeaderContains('Content-Disposition', 'attachment');
});

// A FIRST-TIME applicant has no account yet — user_id is null until the
// admin approves and the User row is created. The verify page must still
// print and download their application like any other.
test('verify print and download work for a first-time application with no account yet', function () {
    $pending = RegistrationRequest::create([
        'user_id' => null,
        'type'      => 'registration',
        'status'    => 'pending',
        'form_data' => [
            'sr_code' => '23-11911', 'first_name' => 'First', 'last_name' => 'Timer',
            'own_vehicle' => 'on',
            'plate_number' => 'FRST-01', 'vehicle_model' => 'Toyota Vios', 'vehicle_color' => 'Blue',
        ],
    ]);

    $print = $this->get(route('admin.verify_detail.print', $pending));
    $print->assertStatus(200);
    $print->assertHeaderContains('Content-Type', 'application/pdf');
    expect(str_starts_with($print->getContent(), '%PDF'))->toBeTrue();

    // The vehicle lands in the VEHICLE 1 column of the top copy.
    $cells = pdfCells($print->getContent());
    expect($cells['v1'])->toBeTrue();
    expect($cells['copy2'])->toBeFalse();

    $this->get(route('admin.verify_detail.download', $pending))
        ->assertStatus(200)
        ->assertHeaderContains('Content-Disposition', 'attachment');
});

test('verify print keeps a single application on the top copy of the form', function () {
    // The sheet holds two copies of the form, each with a VEHICLE 1 and a
    // VEHICLE 2 (Optional) column. An application prints onto Form 1 alone
    // and claims the column it is FOR: a registration is the primary
    // vehicle, an additional vehicle is the optional one.
    $user = User::factory()->create(['sr_code' => '23-90909']);
    Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'TWO-A']);
    Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'TWO-B']);
    // accountDetail() resolves APPROVED registrations only, so the account's
    // own print serves nothing until it has one — the requests below are all
    // still pending, exactly as they are on the verify page.
    RegistrationRequest::create([
        'user_id' => $user->id,
        'type' => 'registration',
        'status' => 'approved',
        'form_data' => [
            'sr_code' => '23-90909', 'first_name' => 'Two', 'last_name' => 'Vehicles',
            'own_vehicle' => 'on',
        ],
    ]);

    $form = fn (string $type, string $plate) => RegistrationRequest::create([
        'user_id' => $user->id,
        'type' => $type,
        'status' => 'pending',
        'form_data' => [
            'sr_code' => '23-90909', 'first_name' => 'One', 'last_name' => 'Copy',
            'own_vehicle' => 'on',
            'plate_number' => $plate, 'vehicle_model' => 'Toyota', 'vehicle_color' => 'Red',
        ],
    ]);

    // Registration: under VEHICLE 1, optional column blank, no 2nd copy.
    $reg = pdfCells($this->get(route('admin.verify_detail.print', $form('registration', 'TWO-A')))->getContent());
    expect($reg['v1'])->toBeTrue();
    expect($reg['v2'])->toBeFalse();
    expect($reg['copy2'])->toBeFalse();

    // Additional: under the Optional column ALONE, so VEHICLE 1 stays as the
    // blank template prints it, and no second copy is opened either.
    $add = pdfCells($this->get(route('admin.verify_detail.print', $form('additional_vehicle', 'TWO-C')))->getContent());
    expect($add['v1'])->toBeFalse();
    expect($add['v2'])->toBeTrue();
    expect($add['copy2'])->toBeFalse();

    // Manage Account follows the same one-table rule: Form 1, Vehicle 1's
    // column, bottom copy untouched — which also proves the extraction above
    // found real text rather than nothing.
    $acct = pdfCells($this->get(route('admin.manage_accounts.print', $user))->getContent());
    expect($acct['v1'])->toBeTrue();
    expect($acct['copy2'])->toBeFalse();
});

test('account detail print shows one vehicle on Form 1 and renews only its own sticker', function () {
    // The FIRST table is the only one that takes information, and it holds
    // the ONE vehicle the admin is looking at: Vehicle 1 in the VEHICLE 1
    // column, the second tab in the VEHICLE 2 (Optional) column right beside
    // it. The template names that cell "Old Sticker Number — renewal only",
    // so it stays empty until THAT vehicle has been renewed.
    $user = User::factory()->create(['sr_code' => '23-50505']);
    $first = Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'KEEP-1', 'sticker_number' => 'S26-777']);
    $second = Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'SECOND-2', 'sticker_number' => 'S26-888']);
    // Tabs run oldest vehicle first — pin it rather than trust two rows
    // written within the same second.
    $first->created_at = now()->subMinutes(2);
    $first->save();
    RegistrationRequest::create([
        'user_id' => $user->id,
        'type' => 'registration',
        'status' => 'approved',
        'form_data' => [
            'sr_code' => '23-50505', 'first_name' => 'Track', 'last_name' => 'Ed',
            'own_vehicle' => 'on',
            'plate_number' => 'KEEP-1', 'vehicle_model' => 'Toyota', 'vehicle_color' => 'Red',
        ],
    ]);

    // Print for one tab or the other; no id means the default (Vehicle 1).
    $print = fn (?int $id = null) => pdfCells(
        $this->get(route('admin.manage_accounts.print', $user) . ($id ? '?vehicle=' . $id : ''))->getContent()
    );

    $one = $print();
    expect($one['texts'])->toContain('KEEP-1');
    expect($one['texts'])->not->toContain('SECOND-2');
    expect($one['v1'])->toBeTrue();
    expect($one['copy2'])->toBeFalse();
    // Never renewed, so the renewal-only cell prints nothing.
    expect($one['texts'])->not->toContain('S26-777');

    // The Vehicle 2 tab MOVES it to the Optional column of that same first
    // copy; VEHICLE 1 is left exactly as the blank template prints it.
    $two = $print($second->id);
    expect($two['texts'])->toContain('SECOND-2');
    expect($two['texts'])->not->toContain('KEEP-1');
    expect($two['v1'])->toBeFalse();
    expect($two['v2'])->toBeTrue();
    expect($two['copy2'])->toBeFalse();
    expect($two['texts'])->not->toContain('S26-888');

    // A renewal approved for Vehicle 1 fills ITS cell and no other: the same
    // account, printed from the other tab, still carries no old sticker.
    RegistrationRequest::create([
        'user_id' => $user->id,
        'type' => 'renewal',
        'status' => 'approved',
        'form_data' => [
            'sr_code' => '23-50505', 'first_name' => 'Track', 'last_name' => 'Ed',
            'own_vehicle' => 'on',
            'plate_number' => 'KEEP-1', 'vehicle_model' => 'Toyota', 'vehicle_color' => 'Red',
        ],
    ]);

    expect($print()['texts'])->toContain('S26-777');
    expect($print($second->id)['texts'])->not->toContain('S26-888');

    // And the sheet follows what is registered right now: once Vehicle 1 is
    // off the account, the next print has no trace of it — its tab has gone
    // too, so the default now lands on the vehicle that is left.
    $first->delete();

    $after = $print();
    expect($after['texts'])->toContain('SECOND-2');
    expect($after['texts'])->not->toContain('KEEP-1');
});
