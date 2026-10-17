<?php

// ============================================================
// TEST: THE SEARCH BOX READS EVERY COLUMN ITS TABLE SHOWS.
//
// Each list page grew its columns over time and the box did not always
// follow: a student's sticker number — the thing they are most often asked
// about at the gate — was invisible to the filter on Manage Records, a
// guest could only be found by name, and the guest-slot board could not be
// narrowed by its own status badge. One test per list pins the rule: if a
// column is on the screen, the box finds it.
//
// It also pins the in-place markers on the three pages that used to reload
// the whole page on every keystroke: their results blocks are data-refresh
// regions now, so live_search.js repaints them while the caret stays in
// the box.
// ============================================================

use App\Models\CapturedFrame;
use App\Models\DeniedEntry;
use App\Models\EntryLog;
use App\Models\EntryRecord;
use App\Models\GuestRecord;
use App\Models\GuestSlot;
use App\Models\Guard;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->admin = \App\Models\Admin::create([
        'name' => 'Test Admin',
        'email' => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($this->admin, 'admin');

    Storage::fake('public');
});

// ---- Manage Records, student tab ----

test('the student records box finds a row by sticker, time and validity', function () {
    EntryRecord::create([
        'sr_code' => '23-80001', 'full_name' => 'Alpha One', 'dept' => 'CICS',
        'plate_number' => 'ABC-123', 'vehicle_type' => 'Motorcycle',
        'entry_date' => now()->toDateString(), 'entry_time' => '07:45:00',
        'sticker_no' => 'S26-845', 'sticker_validity' => 'Valid',
    ]);
    EntryRecord::create([
        'sr_code' => '23-80002', 'full_name' => 'Beta Two', 'dept' => 'CABE',
        'plate_number' => 'XYZ-999', 'vehicle_type' => 'Car',
        'entry_date' => now()->subDay()->toDateString(), 'entry_time' => '16:10:00',
        'sticker_no' => 'S26-100', 'sticker_validity' => 'Expired',
    ]);

    $html = $this->get(route('admin.manage_records', ['search' => 'S26-845']))
        ->assertOk()->getContent();
    expect($html)->toContain('Alpha One')->not->toContain('Beta Two');

    $html = $this->get(route('admin.manage_records', ['search' => '16:10']))
        ->assertOk()->getContent();
    expect($html)->toContain('Beta Two')->not->toContain('Alpha One');

    $html = $this->get(route('admin.manage_records', ['search' => 'Expired']))
        ->assertOk()->getContent();
    expect($html)->toContain('Beta Two')->not->toContain('Alpha One');
});

// ---- Manage Records, guest tab ----

test('the guest records box finds a row by QR slot and time, not name alone', function () {
    GuestRecord::create([
        'full_name' => 'Visitor One', 'qr_code' => 'GUEST-031',
        'entry_date' => now()->toDateString(), 'entry_time' => '09:05:00',
    ]);
    GuestRecord::create([
        'full_name' => 'Visitor Two', 'qr_code' => 'GUEST-045',
        'entry_date' => now()->toDateString(), 'entry_time' => '11:20:00',
    ]);

    $html = $this->get(route('admin.manage_records', ['user_type' => 'guest', 'search' => 'GUEST-031']))
        ->assertOk()->getContent();
    expect($html)->toContain('Visitor One')->not->toContain('Visitor Two');

    $html = $this->get(route('admin.manage_records', ['user_type' => 'guest', 'search' => '11:20']))
        ->assertOk()->getContent();
    expect($html)->toContain('Visitor Two')->not->toContain('Visitor One');
});

// ---- Guard records, both tabs ----

test('the guard records box searches every column on both tabs', function () {
    $guard = Guard::factory()->create(['name' => 'Gate Guard', 'email' => 'gate@lagda.edu']);

    EntryRecord::create([
        'sr_code' => '23-80011', 'full_name' => 'Moto Student', 'dept' => 'CEAS',
        'plate_number' => 'MOT-1', 'vehicle_type' => 'Motorcycle',
        'entry_date' => now()->toDateString(), 'entry_time' => '08:00:00',
        'sticker_no' => 'S26-811', 'sticker_validity' => 'Valid',
    ]);
    GuestRecord::create([
        'full_name' => 'Late Visitor', 'qr_code' => 'GUEST-077',
        'entry_date' => now()->toDateString(), 'entry_time' => '17:55:00',
    ]);

    $html = $this->actingAs($guard, 'guard')
        ->get(route('guard.records', ['search' => 'Motorcycle']))
        ->assertOk()->getContent();
    expect($html)->toContain('Moto Student');

    $html = $this->actingAs($guard, 'guard')
        ->get(route('guard.records', ['user_type' => 'guest', 'search' => 'GUEST-077']))
        ->assertOk()->getContent();
    expect($html)->toContain('Late Visitor');
});

// ---- Flagged Entries, both tabs ----

test('the flagged box finds a row by vehicle, sticker and flag reason', function () {
    EntryLog::create([
        'sr_code' => '23-80021', 'full_name' => 'Flagged Student', 'department' => 'CICS',
        'vehicle_type' => 'Motorcycle', 'sticker_number' => 'S26-821',
        'is_flagged' => true, 'flag_reason' => 'Multiple Entry',
        'scanned_at' => now(), 'source' => 'qr',
    ]);
    DeniedEntry::create([
        'sr_code' => '23-80022', 'full_name' => 'Turned Student', 'department' => 'CABE',
        'vehicle_type' => 'Car', 'sticker_no' => 'S26-303',
        'flag_reason' => 'Expired sticker', 'denied_at' => now(),
    ]);

    $html = $this->get(route('admin.flagged_entries', ['search' => 'Motorcycle']))
        ->assertOk()->getContent();
    expect($html)->toContain('Flagged Student')->not->toContain('Turned Student');

    $html = $this->get(route('admin.flagged_entries', ['search' => 'S26-303']))
        ->assertOk()->getContent();
    expect($html)->toContain('Turned Student')->not->toContain('Flagged Student');

    $html = $this->get(route('admin.flagged_entries', ['search' => 'Multiple Entry']))
        ->assertOk()->getContent();
    expect($html)->toContain('Flagged Student')->not->toContain('Turned Student');
});

test('the Frame Warnings tab searches its own columns', function () {
    Storage::disk('public')->put('frames/search-flag.jpg', 'bytes');
    CapturedFrame::create([
        'camera_name' => 'East Gate', 'image_path' => 'frames/search-flag.jpg',
        'captured_date' => now()->toDateString(), 'captured_time' => '08:00:00',
        'flagged_at' => now(), 'flagged_by' => 'Guard One',
    ]);

    // By who raised it: the name is not a column OF this tab's table, but
    // it is on the row's record, and the box reads the record — the row
    // that comes back is the one whose warning cell says Gate Bypass.
    $html = $this->get(route('admin.flagged_entries', ['view' => 'frames', 'search' => 'Guard One']))
        ->assertOk()->getContent();
    expect($html)->toContain('Gate Bypass');

    // By the day it was taken, in the shape the row is stored in.
    $html = $this->get(route('admin.flagged_entries', ['view' => 'frames', 'search' => now()->toDateString()]))
        ->assertOk()->getContent();
    expect($html)->toContain(now()->format('M d, Y'));

    // A word that matches nothing says so, in the tab's own words.
    $html = $this->get(route('admin.flagged_entries', ['view' => 'frames', 'search' => 'no-such-frame']))
        ->assertOk()->getContent();
    expect($html)->toContain('No frame warnings yet.');
});

// ---- Manage Accounts ----

test('the accounts box finds a student by their sticker number', function () {
    $holder = User::factory()->create(['sr_code' => '23-81234', 'name' => 'Sticker Holder']);
    Vehicle::factory()->create(['user_id' => $holder->id, 'sticker_number' => 'S26-902']);
    $other = User::factory()->create(['sr_code' => '23-81235', 'name' => 'Nobody Else']);
    Vehicle::factory()->create(['user_id' => $other->id, 'sticker_number' => 'S26-903']);

    $html = $this->get(route('admin.manage_accounts', ['search' => 'S26-902']))
        ->assertOk()->getContent();
    expect($html)->toContain('Sticker Holder')->not->toContain('Nobody Else');
});

// ---- Guest-slot board ----

test('the guest-slot board finds slots by their status badge', function () {
    GuestSlot::create([
        'slot_code' => 'GUEST-101', 'status' => 'OCCUPIED',
        'qr_code' => 'qr-one', 'guest_name' => 'Busy Guest',
    ]);
    GuestSlot::create(['slot_code' => 'GUEST-102', 'status' => 'EMPTY', 'qr_code' => 'qr-two']);

    $html = $this->get(route('admin.temp_qrcode', ['search' => 'OCCUPIED']))
        ->assertOk()->getContent();
    expect($html)->toContain('Busy Guest');

    $html = $this->get(route('admin.temp_qrcode', ['search' => 'GUEST-102']))
        ->assertOk()->getContent();
    expect($html)->toContain('GUEST-102')->not->toContain('Busy Guest');
});

// ---- Captured frames ----

test('the captured-frames box finds a frame by date and time, not camera alone', function () {
    Storage::disk('public')->put('frames/search-a.jpg', 'bytes');
    CapturedFrame::create([
        'camera_name' => 'East Gate', 'image_path' => 'frames/search-a.jpg',
        'captured_date' => now()->toDateString(), 'captured_time' => '07:30:00',
    ]);
    Storage::disk('public')->put('frames/search-b.jpg', 'bytes');
    CapturedFrame::create([
        'camera_name' => 'West Gate', 'image_path' => 'frames/search-b.jpg',
        'captured_date' => now()->subDays(2)->toDateString(), 'captured_time' => '18:45:00',
    ]);

    $html = $this->get(route('admin.captured_frames', ['search' => now()->subDays(2)->toDateString()]))
        ->assertOk()->getContent();
    expect($html)->toContain('West Gate')->not->toContain('East Gate');

    $html = $this->get(route('admin.captured_frames', ['search' => '18:45']))
        ->assertOk()->getContent();
    expect($html)->toContain('West Gate')->not->toContain('East Gate');
});

// ---- in-place search markers ----

test('the pages that used to reload on every keystroke carry the in-place markers', function () {
    // Admin captured frames: the whole results block is one region, so a
    // search that matches nothing can still repaint the empty state.
    $html = $this->get(route('admin.captured_frames'))->assertOk()->getContent();
    expect($html)->toContain('id="admin-frames-region"')
        ->and($html)->toContain('data-refresh')
        ->and($html)->toContain('live_search');

    // The guest-slot board: the same region idiom over the qr-table.
    $html = $this->get(route('admin.temp_qrcode'))->assertOk()->getContent();
    expect($html)->toContain('id="qr-slots-table"')
        ->and($html)->toContain('data-refresh')
        ->and($html)->toContain('live_search');

    // The guard's frames page.
    $guard = Guard::factory()->create(['name' => 'Marker Guard', 'email' => 'marker@lagda.edu']);
    $html = $this->actingAs($guard, 'guard')->get(route('guard.frames'))->assertOk()->getContent();
    expect($html)->toContain('id="guard-frames-region"')
        ->and($html)->toContain('data-refresh')
        ->and($html)->toContain('live_search');
});
