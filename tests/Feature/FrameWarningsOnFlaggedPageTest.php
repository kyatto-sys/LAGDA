<?php

// ============================================================
// TEST: FRAME WARNINGS ON THE FLAGGED ENTRIES PAGE.
//
// A guard's warning on a captured photograph has to reach the admin somewhere
// the admin actually reads. These hold it to that, and to the decision that it
// is a tab of its own rather than rows mixed in with entry flags â€” the two
// have no fields in common, and one table with half its cells blank is a table
// nobody reads.
// ============================================================

use App\Models\CapturedFrame;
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

function frameTabHtml($test): string
{
    return $test->get(route('admin.flagged_entries', ['view' => 'frames']))
        ->assertOk()->getContent();
}

test('a guard frame warning is listed under the Frame Warnings tab', function () {
    $html = frameTabHtml($this);

    expect($html)->toContain('Frame Warnings');
    expect($html)->toContain('Gate Bypass');
});

test('the frame warning table carries the photograph and who raised it', function () {
    $html = frameTabHtml($this);

    // The photograph is the reason the guard pointed at the frame at all, so
    // it has to be here â€” a table of names and dates would not tell an admin
    // which vehicle to look at.
    expect($html)->toContain('storage/frames/warned.jpg');

    // And the two halves of the warning: who, and when.
    expect($html)->toContain('raised');
});

test('the three lists are tabs, and only one table is on the page at a time', function () {
    // Stacking full tables turns a page meant for scanning into a scroll. One
    // table at a time, chosen by a tab.
    $html = frameTabHtml($this);

    expect(substr_count($html, '<table'))->toBe(1);

    // Both tabs are always offered, so nothing is hidden behind guessing a URL.
    foreach (['Entry Flags', 'Frame Warnings'] as $tab) {
        expect($html)->toContain($tab);
    }
    // Two, not three: a refused scan and a rapid re-entry are the same
    // columns about the same person, so they share one table.
    expect($html)->not->toContain('Denied Entries');
});

test('each tab opens its own list', function () {
    $entries = $this->get(route('admin.flagged_entries', ['view' => 'entries']))->assertOk()->getContent();
    expect($entries)->toContain('<th>SR Code</th>');

    $frames = frameTabHtml($this);
    expect($frames)->toContain('<th>Warning</th>');
    expect($frames)->toContain('View Photo');

    // Two tabs: a refusal and a rapid re-entry are the same columns about the
    // same person, so they share the entry-flags table rather than having one
    // of their own.
});

test('an unknown tab falls back to the entry flags instead of failing', function () {
    // An old bookmark, or a typo in a link, should open the page rather than
    // show an error to the person who has to fix it.
    $html = $this->get(route('admin.flagged_entries', ['view' => 'nonsense']))
        ->assertOk()->getContent();

    expect($html)->toContain('<th>SR Code</th>');
    expect($html)->not->toContain('<th>Warning</th>');
});

test('the warning is named, and carries nothing else', function () {
    // A photo has no reason string of its own, so what it IS has to be said in
    // words. "Gate Bypass" says it. The guard who raised it is deliberately not
    // on the row: this is an admin's reading list, and a name against it tells
    // them nothing they can act on.
    $html = frameTabHtml($this);

    expect($html)->toContain('Gate Bypass');
    expect($html)->not->toContain('Juan Dela Cruz');
    expect($html)->not->toContain('Default Guard');
});

test('View Photo opens the photo in a popup closed by the X in its corner', function () {
    $html = frameTabHtml($this);

    expect($html)->toContain('id="warnPhotoModal"');
    expect($html)->toContain('img-modal-close');   // the same corner X the
    expect($html)->toContain('fa-xmark');          // captured-frames popup uses
    expect($html)->toContain('function closeWarnPhoto()');
    expect($html)->toContain('function openWarnPhoto(');
    // The photo travels on a data-attribute, so a URL containing a quote can
    // never break the javascript that opens it.
    expect($html)->toContain('data-src="');
    expect($html)->toContain('openWarnPhoto(this)');
});

test('an admin can unflag a guard warning, and the frame goes back to normal', function () {
    $html = frameTabHtml($this);
    expect($html)->toContain('/admin/flagged/frame/' . $this->warned->id . '/clear');

    $this->patch(route('admin.flagged_entries.clear_frame', $this->warned->id))
            ->assertRedirect();

    // Cleared, not hidden: a frame with no warning on it and a frame whose
    // warning was dismissed are the same thing to a guard at the wall, and a
    // cleared warning left in place would come back on the next poll.
    expect($this->warned->fresh()->flagged_at)->toBeNull();
    expect($this->warned->fresh()->flagged_by)->toBeNull();
    expect(frameTabHtml($this))->toContain('No frame warnings yet');
});

test('the tab keeps its count, so an admin knows whether to look', function () {
    // The page is opened to answer "is there anything here". That is answered
    // by the tab label, not by scrolling to a table and counting.
    $html = frameTabHtml($this);

    expect($html)->toContain('tab-count');
    expect(preg_match_all('/tab-count">(\d+)</', $html, $m))->toBe(2);
    expect($m[1][1])->toBe('1');   // one warned frame
});

test('a frame with no warning is not listed', function () {
    CapturedFrame::create([
        'camera_name' => 'Gate Camera',
        'image_path' => 'frames/quiet.jpg',
        'captured_date' => now()->toDateString(),
        'captured_time' => '09:00:00',
    ]);
    Storage::disk('public')->put('frames/quiet.jpg', 'bytes');

    $html = frameTabHtml($this);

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

    expect(frameTabHtml($this))->not->toContain('frames/gone.jpg');
});

test('the date filter narrows the list', function () {
    $today = now()->toDateString();
    $yesterday = now()->subDay()->toDateString();

    CapturedFrame::create([
        'camera_name' => 'Gate Camera',
        'image_path' => 'frames/old.jpg',
        'captured_date' => $yesterday,
        'captured_time' => '07:00:00',
        'flagged_at' => now()->subDay(),
        'flagged_by' => 'Juan Dela Cruz',
    ]);
    Storage::disk('public')->put('frames/old.jpg', 'bytes');

    $todayHtml = $this->get(route('admin.flagged_entries', ['view' => 'frames', 'date' => $today]))
        ->assertOk()->getContent();
    expect($todayHtml)->toContain('frames/warned.jpg');
    expect($todayHtml)->not->toContain('frames/old.jpg');

    $oldHtml = $this->get(route('admin.flagged_entries', ['view' => 'frames', 'date' => $yesterday]))
        ->assertOk()->getContent();
    expect($oldHtml)->toContain('frames/old.jpg');
    expect($oldHtml)->not->toContain('frames/warned.jpg');
});

test('a future date is ignored rather than showing an empty page', function () {
    $tomorrow = now()->addDay()->toDateString();

    $html = $this->get(route('admin.flagged_entries', ['view' => 'frames', 'date' => $tomorrow]))
        ->assertOk()->getContent();

    expect($html)->toContain('frames/warned.jpg');
});

test('the frame tab says so when there is nothing to show', function () {
    CapturedFrame::whereKey($this->warned->id)->update(['flagged_at' => null]);

    expect(frameTabHtml($this))->toContain('No frame warnings yet');
});
