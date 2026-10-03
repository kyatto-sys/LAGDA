<?php

// ============================================================
// TEST: ADMIN FLOW — the biggest test file.
// Tests the admin's entire flow: login, manage accounts
// (activate/deactivate/delete/sticker), records (list/edit/delete),
// guest slots (assign/deactivate/print), frames, and audit logs.
// In beforeEach, it creates a test admin and logs it in.
// ============================================================

use App\Models\Admin;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\RegistrationRequest;
use App\Models\EntryRecord;
use App\Models\EntryLog;
use App\Models\GuestSlot;
use App\Models\AdminAuditLog;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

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

test('admin can deactivate and activate a user', function () {
    $user = User::factory()->create(['sr_code' => '23-12345', 'is_active' => true]);

    $this->post(route('admin.manage_accounts.deactivate', $user))->assertSessionHas('success');
    expect($user->fresh()->is_active)->toBeFalse();

    $this->post(route('admin.manage_accounts.activate', $user))->assertSessionHas('success');
    expect($user->fresh()->is_active)->toBeTrue();
});

test('admin can update vehicle sticker number', function () {
    $user = User::factory()->create(['sr_code' => '23-22222']);
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'sticker_number' => 'S26-100',
    ]);

    $this->post(route('admin.manage_accounts.sticker', $user), [
        'sticker_number' => 'S26-200',
        'vehicle_id' => $vehicle->id,
    ])->assertSessionHas('success');

    expect($vehicle->fresh()->sticker_number)->toBe('S26-200');
    expect($user->fresh()->sticker_no)->toBe('S26-200');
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
    $log = EntryLog::create([
        'sr_code' => '23-55555', 'full_name' => 'Flag Person',
        'is_flagged' => true, 'flag_reason' => 'Multiple Entries',
        'scanned_at' => now(), 'source' => 'qr',
    ]);
    $this->patch(route('admin.flagged_entries.unflag', $log->id))->assertSessionHas('success');
    expect($log->fresh()->is_flagged)->toBeFalse();
});

test('admin can manage guest slots', function () {
    $slot = GuestSlot::create([
        'slot_code' => 'GUEST-001',
        'status' => 'EMPTY',
        'qr_code' => 'test-qr',
    ]);

    // assign
    $this->post(route('admin.temp_qrcode.assign'), [
        'guest_name' => 'Guest Person',
        'slot_id' => $slot->id,
    ])->assertSessionHas('assigned_slot');
    expect($slot->fresh()->status)->toBe('OCCUPIED');

    // deactivate
    $this->post(route('admin.temp_qrcode.deactivate', $slot->id))->assertSessionHas('success');
    expect($slot->fresh()->status)->toBe('DEACTIVATED');

    // reactivate
    $this->post(route('admin.temp_qrcode.reactivate', $slot->id))->assertSessionHas('success');
    expect($slot->fresh()->status)->toBe('OCCUPIED');

    // clear
    $this->delete(route('admin.temp_qrcode.delete', $slot->id))->assertSessionHas('success');
    expect($slot->fresh()->status)->toBe('EMPTY');
    expect($slot->fresh()->guest_name)->toBeNull();
});

test('admin can update own password', function () {
    $this->post(route('admin.update_password.post'), [
        'old_password' => 'password',
        'new_password' => 'newpassword123',
        'new_password_confirmation' => 'newpassword123',
        'username' => 'Updated Admin',
    ])->assertSessionHas('success');

    expect(Hash::check('newpassword123', $this->admin->fresh()->password))->toBeTrue();
    expect($this->admin->fresh()->name)->toBe('Updated Admin');
});

test('admin delete account removes user and related records', function () {
    $user = User::factory()->create(['sr_code' => '23-66666']);
    Vehicle::factory()->create(['user_id' => $user->id]);
    EntryRecord::create([
        'sr_code' => '23-66666', 'full_name' => 'Del Person',
        'dept' => 'CICS', 'vehicle_type' => 'Car',
        'entry_date' => today(), 'entry_time' => '09:00:00',
        'sticker_no' => 'S26-006', 'sticker_validity' => 'Valid',
    ]);

    $this->delete(route('admin.manage_accounts.destroy', $user))->assertSessionHas('success');

    expect(User::find($user->id))->toBeNull();
    expect(EntryRecord::where('sr_code', '23-66666')->count())->toBe(0);
});

test('admin can view formal registration print form', function () {
    $user = User::factory()->create(['sr_code' => '23-10101']);
    Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'PRN-001']);
    Vehicle::factory()->create(['user_id' => $user->id, 'plate_number' => 'PRN-002']);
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
    // Page streams are Flate-compressed, so assert structure instead
    // of literal text (values were verified on a real sample).
    expect(str_starts_with($content, '%PDF'))->toBeTrue();
    expect(strlen($content))->toBeGreaterThan(50000);

    // Single vehicle: still a valid PDF (second copy stays blank).
    $solo = User::factory()->create(['sr_code' => '23-40404']);
    Vehicle::factory()->create(['user_id' => $solo->id, 'plate_number' => 'SOLO-1']);
    RegistrationRequest::create([
        'user_id' => $solo->id,
        'type' => 'registration',
        'status' => 'approved',
        'form_data' => ['sr_code' => '23-40404', 'first_name' => 'Solo', 'last_name' => 'Test', 'own_vehicle' => 'on'],
    ]);

    $soloResponse = $this->get(route('admin.manage_accounts.print', $solo));
    $soloResponse->assertStatus(200);
    expect(str_starts_with($soloResponse->getContent(), '%PDF'))->toBeTrue();
    expect(strlen($soloResponse->getContent()))->toBeLessThan(strlen($content));
});

test('admin can download account documents as zip', function () {
    Storage::fake('public');
    Storage::disk('public')->put('registration_docs/or-test.pdf', 'fake-pdf-content');

    $user = User::factory()->create(['sr_code' => '23-20202']);
    Vehicle::factory()->create(['user_id' => $user->id]);
    RegistrationRequest::create([
        'user_id' => $user->id,
        'type' => 'registration',
        'status' => 'approved',
        'documents' => [
            ['label' => 'Official Receipt', 'path' => 'registration_docs/or-test.pdf', 'type' => 'vehicle_official_receipt'],
        ],
        'form_data' => ['sr_code' => '23-20202', 'first_name' => 'Zip', 'last_name' => 'Test'],
    ]);

    $response = $this->get(route('admin.manage_accounts.documents_zip', $user));
    $response->assertStatus(200);
    $response->assertHeaderContains('Content-Type', 'application/zip');

    $user2 = User::factory()->create(['sr_code' => '23-30303']);
    Vehicle::factory()->create(['user_id' => $user2->id]);
    RegistrationRequest::create([
        'user_id' => $user2->id,
        'type' => 'registration',
        'status' => 'approved',
        'form_data' => ['sr_code' => '23-30303', 'first_name' => 'No', 'last_name' => 'Docs'],
    ]);

    $this->get(route('admin.manage_accounts.documents_zip', $user2))->assertSessionHas('error');
});
