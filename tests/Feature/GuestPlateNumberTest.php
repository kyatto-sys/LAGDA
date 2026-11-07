<?php

use App\Models\Admin;
use App\Models\GuestSlot;
use App\Models\Guard;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

// TEST: the GUEST PASS carries the visitor's VEHICLE PLATE NUMBER everywhere
// the pass is seen — the Generate QR for Guest page (form + table column),
// the guard's scan-card answer, the Pi kiosk's online fallback, and the
// offline sync payload the kiosk caches. A guest pass without a plate
// cannot be matched to the vehicle at the gate, so assigning one now
// REQUIRES the plate; slots from before the column existed keep working
// and simply show no plate.

beforeEach(function () {
    $this->admin = Admin::create([
        'name'     => 'Test Admin',
        'email'    => 'admin@lagda.edu',
        'password' => Hash::make('admin123'),
    ]);

    $this->slot = GuestSlot::create([
        'slot_code' => 'GUEST-001',
        'status'    => 'EMPTY',
        'qr_code'   => 'fake-qr',
    ]);
});

test('assigning a guest requires the plate number and stores it uppercased', function () {
    $this->actingAs($this->admin, 'admin');

    // Without a plate the assignment is refused — same as a missing name.
    $this->post(route('admin.temp_qrcode.assign'), [
        'first_name' => 'Juan',
        'last_name'  => 'Dela Cruz',
        'slot_id'    => $this->slot->id,
    ])->assertSessionHasErrors('plate_number');

    expect($this->slot->fresh()->status)->toBe('EMPTY');

    // With a plate it assigns, and the case is normalized so one vehicle
    // never reads as two.
    $this->post(route('admin.temp_qrcode.assign'), [
        'first_name'   => 'Juan',
        'last_name'    => 'Dela Cruz',
        'plate_number' => 'abc-1234',
        'slot_id'      => $this->slot->id,
    ])->assertSessionHas('assigned_plate', 'ABC-1234');

    $slot = $this->slot->fresh();
    expect($slot->status)->toBe('OCCUPIED');
    expect($slot->plate_number)->toBe('ABC-1234');
});

test('the guest table shows the plate column and the form keeps it after assign', function () {
    $this->actingAs($this->admin, 'admin');

    $this->post(route('admin.temp_qrcode.assign'), [
        'first_name'   => 'Juan',
        'last_name'    => 'Dela Cruz',
        'plate_number' => 'ABC-1234',
        'slot_id'      => $this->slot->id,
    ]);

    // The table carries the new column, with the plate on the occupied row.
    $page = $this->get(route('admin.temp_qrcode'))->assertOk();
    $page->assertSee('Vehicle Plate Number');
    $page->assertSee('ABC-1234');

    // The form repopulates with the assigned plate, like the name.
    $page->assertSee('value="ABC-1234"', false);

    // And the slot is findable BY ITS PLATE through the page's search.
    $this->get(route('admin.temp_qrcode', ['search' => 'ABC-1234']))
        ->assertOk()
        ->assertSee('Juan Dela Cruz');
});

test('returning or deactivating a slot clears the plate with the name', function () {
    $this->slot->update([
        'guest_name'   => 'Juan Dela Cruz',
        'plate_number' => 'ABC-1234',
        'status'       => 'OCCUPIED',
    ]);

    $this->actingAs($this->admin, 'admin');
    $this->delete(route('admin.temp_qrcode.delete', $this->slot->id))->assertSessionHas('success');

    $slot = $this->slot->fresh();
    expect($slot->status)->toBe('EMPTY');
    expect($slot->guest_name)->toBeNull();
    expect($slot->plate_number)->toBeNull();

    // Same clearing on deactivation — a deactivated pass must not keep
    // showing the last visitor's vehicle anywhere.
    $slot->update(['guest_name' => 'Maria Clara', 'plate_number' => 'XYZ-7890', 'status' => 'OCCUPIED']);
    $this->post(route('admin.temp_qrcode.deactivate', $slot->id))->assertSessionHas('success');

    $slot->refresh();
    expect($slot->status)->toBe('DEACTIVATED');
    expect($slot->plate_number)->toBeNull();
});

test('the guard scan card answer carries the plate under the guest name', function () {
    $this->slot->update([
        'guest_name'   => 'Juan Dela Cruz',
        'plate_number' => 'ABC-1234',
        'status'       => 'OCCUPIED',
    ]);

    $guard = Guard::factory()->create();
    $qr = Crypt::encryptString('guest|GUEST-001');

    // The scan page's JS asks with Accept: JSON — and the answer that feeds
    // the result card now includes the vehicle the guard can see.
    $this->actingAs($guard, 'guard')
        ->postJson(route('guard.scan_qr.post'), ['qr_code' => $qr])
        ->assertOk()
        ->assertJson([
            'status'       => 'GRANTED',
            'type'         => 'guest',
            'full_name'    => 'Juan Dela Cruz',
            'plate_number' => 'ABC-1234',
            'slot_code'    => 'GUEST-001',
        ]);
});

test('the kiosk online fallback and the offline sync payload carry the plate', function () {
    $this->slot->update([
        'guest_name'   => 'Juan Dela Cruz',
        'plate_number' => 'ABC-1234',
        'status'       => 'OCCUPIED',
    ]);

    // 1) The Pi's online answer (POST /api/verify-qr — token-authenticated,
    //    same as the kiosk's client).
    $this->postJson('/api/verify-qr', [
        'qr_code' => Crypt::encryptString('guest|GUEST-001'),
    ], ['Authorization' => 'Bearer ' . config('app.yolo_api_token')])
        ->assertOk()->assertJson([
            'status'       => 'GRANTED',
            'type'         => 'guest',
            'plate_number' => 'ABC-1234',
        ]);

    // 2) The sync payload the Pi caches for OFFLINE guest verification —
    //    the plate rides along so the kiosk LCD can show it too.
    $this->getJson('/api/sync/data?token=' . config('app.yolo_api_token'))
        ->assertOk()
        ->assertJsonPath('guest_slots.0.slot_code', 'GUEST-001')
        ->assertJsonPath('guest_slots.0.plate_number', 'ABC-1234');
});

test('the assign nudges use the panel popup instead of the browser alert', function () {
    $this->actingAs($this->admin, 'admin');

    $page = $this->get(route('admin.temp_qrcode'))->assertOk();

    // The styled single-OK popup is on the page and is what the
    // "no slot selected" / "no guest name" checks call.
    $page->assertSee('id="alertModal"', false);
    $page->assertSee("showAlertModal('No Slot Selected'", false);
    $page->assertSee("showAlertModal('Missing Guest Name'", false);

    // The browser's native alert() — the lone unstyled dialog on the
    // panel — is gone from the assign flow.
    $page->assertDontSee("alert('Please select a slot", false);
    $page->assertDontSee("alert('Please fill out", false);
});
