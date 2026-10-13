<?php

// ============================================================
// TEST: FRAME WARNINGS ON THE FLAGGED ENTRIES PAGE.
//
// A guard's warning on a captured photograph has to reach the admin somewhere
// the admin actually looks. These hold it to that, and to the decision that it
// is a table of its own rather than rows mixed in with entry flags — the two
// have no fields in common, and one table with half its cells blank is a table
// nobody reads.
// ============================================================

use App\Models\CapturedFrame;
use App\Models\EntryLog;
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

    $this->warned = CapturedFrame::create([
        'camera_name' => 'Gate Camera',
        'image_path' => 'frames/warned.jpg',
        'captured_date' => now()->toDateString(),
        'captured_time' => '07:34:12',
        'flagged_at' => now()->subMinutes(20),
        'flagged_by' => 'Juan Dela Cruz',
    ]);
    Storage::disk('public')->put('frames/warned.jpg', 'bytes');
});

function flaggedPageHtml($test): string
{
    return $test->get(route('admin.flagged_entries'))->assertOk()->getContent();
}

test('a guard frame warning is listed on the flagged entries page', function () {
    $html = flaggedPageHtml($this);

    expect($html)->toContain('Frame Warnings');
    expect($html)->toContain('Juan Dela Cruz');
});

test('the frame warning table carries the photograph and who raised it', function () {
    $html = flaggedPageHtml($this);

    // The photograph is the reason the guard pointed at the frame at all, so
    // it has to be here — a table of names and dates would not tell an admin
    // which vehicle to look at.
    expect($html)->toContain('storage/frames/warned.jpg');

    // And the two halves of the warning: who, and when.
    expect($html)->toContain('Juan Dela Cruz');
    expect($html)->toContain('raised');
});

test('the two kinds of warning sit in two tables, not one', function () {
    $html = flaggedPageHtml($this);

    expect(substr_count($html, '<table'))->toBeGreaterThanOrEqual(2);

    // Each table is introduced, so an admin reading a row knows what kind of
    // warning they are looking at without having to remember which half of
    // the page they scrolled to.
    expect($html)->toContain('Entry Flags');
    expect($html)->toContain('Frame Warnings');

    // The entry table keeps its own columns; the frame table does not borrow
    // fields it has no answer for.
    expect($html)->toContain('Flag Reason');
    expect($html)->toContain('<th>Photo</th>');
});

test('a frame with no warning is not listed', function () {
    CapturedFrame::create([
        'camera_name' => 'Gate Camera',
        'image_path' => 'frames/quiet.jpg',
        'captured_date' => now()->toDateString(),
        'captured_time' => '09:00:00',
    ]);
    Storage::disk('public')->put('frames/quiet.jpg', 'bytes');

    $html = flaggedPageHtml($this);

    expect($html)->toContain('frames/warned.jpg');
    expect($html)->not->toContain('frames/quiet.jpg');
});

test('a warning on a photograph that has been deleted is left out', function () {
    // Nothing to review, and the admin should not be sent to a Captured Frames
    // page that will show them a broken image in place of the warning.
    CapturedFrame::create([
        'camera_name' => 'Gate Camera',
        'image_path' => 'frames/gone.jpg',
        'captured_date' => now()->toDateString(),
        'captured_time' => '10:00:00',
        'flagged_at' => now(),
        'flagged_by' => 'Someone',
    ]);

    expect(flaggedPageHtml($this))->not->toContain('frames/gone.jpg');
});

test('the date filter narrows both tables', function () {
    $today = now()->toDateString();
    $yesterday = now()->subDay()->toDateString();

    $old = CapturedFrame::create([
        'camera_name' => 'Gate Camera',
        'image_path' => 'frames/old.jpg',
        'captured_date' => $yesterday,
        'captured_time' => '07:00:00',
        'flagged_at' => now()->subDay(),
        'flagged_by' => 'Juan Dela Cruz',
    ]);
    Storage::disk('public')->put('frames/old.jpg', 'bytes');

    $entry = EntryLog::create([
        'sr_code' => '23-99999', 'full_name' => 'Yesterday Student',
        'is_flagged' => true, 'flag_reason' => 'Possible Rapid Re-entry',
        'scanned_at' => now()->subDay(), 'source' => 'qr',
    ]);

    $todayHtml = $this->get(route('admin.flagged_entries', ['date' => $today]))
        ->assertOk()->getContent();

    expect($todayHtml)->toContain('frames/warned.jpg');
    expect($todayHtml)->not->toContain('frames/old.jpg');
    expect($todayHtml)->not->toContain('Yesterday Student');

    $oldHtml = $this->get(route('admin.flagged_entries', ['date' => $yesterday]))
        ->assertOk()->getContent();

    expect($oldHtml)->toContain('frames/old.jpg');
    expect($oldHtml)->not->toContain('frames/warned.jpg');
    expect($oldHtml)->toContain('Yesterday Student');
});

test('a future date is ignored rather than showing an empty page', function () {
    // Same rule as the entries table above it: a date that has not happened
    // cannot hold anything, and pretending it does hides every warning there
    // is.
    $tomorrow = now()->addDay()->toDateString();

    $html = $this->get(route('admin.flagged_entries', ['date' => $tomorrow]))
        ->assertOk()->getContent();

    expect($html)->toContain('frames/warned.jpg');
});

test('the page offers no way for an admin to clear a guard warning', function () {
    $html = flaggedPageHtml($this);

    // Clearing an entry flag is note-taking. Clearing a frame warning would be
    // undoing a guard's judgement about a photograph, which is the guard's
    // call and not the admin's.
    // Slice the frame table itself. Searching for the heading would start the
    // slice at the page's own introduction, which mentions frame warnings, and
    // then run on into the entry table's unflag button at the foot of the page.
    $start = strpos($html, 'frame-warning-table');
    $end = strpos($html, '</table>', $start);
    $table = substr($html, $start, $end - $start);

    expect($table)->not->toBe('');
    expect($table)->not->toContain('unflag');
    expect($table)->not->toContain('flagged_entries.unflag');
});

test('the frame table says so when there is nothing to show', function () {
    CapturedFrame::whereKey($this->warned->id)->update(['flagged_at' => null]);

    $html = flaggedPageHtml($this);

    expect($html)->toContain('Frame Warnings');
    expect($html)->toContain('No frame warnings yet');
});