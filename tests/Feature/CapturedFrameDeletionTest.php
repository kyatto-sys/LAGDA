<?php

// ============================================================
// TEST: deleting a captured frame.
//
// The picture popup no longer carries a Delete button, so the selection
// toolbar is now the ONLY way to remove a frame. That makes it a
// single point of failure worth a test of its own — if bulk delete ever
// breaks, nothing on the page would be able to delete anything at all.
// ============================================================

use App\Models\Admin;
use App\Models\CapturedFrame;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->admin = Admin::create([
        'name' => 'Test Admin',
        'email' => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($this->admin, 'admin');

    Storage::fake('public');

    $this->makeFrame = function (string $name) {
        $path = "frames/$name.jpg";
        Storage::disk('public')->put($path, 'image-bytes');

        return CapturedFrame::create([
            'camera_name' => 'Gate Camera',
            'image_path' => $path,
            'captured_date' => now()->toDateString(),
            'captured_time' => now()->format('H:i:s'),
        ]);
    };
});

// ---- The picture popup carries no delete control ----

test('the picture popup offers nothing that can delete the frame', function () {
    ($this->makeFrame)('a');

    $html = $this->get(route('admin.captured_frames'))->assertOk()->getContent();

    // Slice out the picture popup alone, so the Delete button in the
    // selection toolbar and the bulk confirmation popup cannot be mistaken
    // for one inside it.
    $start = strpos($html, 'id="imgModal"');
    $end = strpos($html, 'id="bulkDeleteModal"');
    expect($start)->not->toBeFalse();
    expect($end)->not->toBeFalse();

    $popup = substr($html, $start, $end - $start);

    expect($popup)->toContain('img-modal-close');   // the X that IS there
    expect($popup)->not->toContain('openDeleteModal');
    expect($popup)->not->toContain('btn-danger');
    expect($popup)->not->toContain('Delete');
});

test('the orphaned single-delete popup and its handler are gone', function () {
    ($this->makeFrame)('a');

    $html = $this->get(route('admin.captured_frames'))->assertOk()->getContent();

    // With the button gone, nothing could open this popup — markup and JS
    // that can never run are just traps for whoever edits this page next.
    expect($html)->not->toContain('id="deleteModal"');
    expect($html)->not->toContain('id="deleteForm"');
    expect($html)->not->toContain('openDeleteModal');
    expect($html)->not->toContain('confirmDelete');
});

// ---- The selection toolbar still deletes ----

test('a single frame can be deleted through the selection toolbar', function () {
    $frame = ($this->makeFrame)('only');

    $this->delete(route('admin.captured_frames.bulk_destroy'), ['ids' => [$frame->id], 'confirm' => 'DELETE'])
        ->assertRedirect(route('admin.captured_frames'))
        ->assertSessionHas('success');

    // Captured frames are hard-deleted, not archived — the row and the
    // picture both go for good, so nothing is left to recover.
    $this->assertDatabaseMissing('captured_frames', ['id' => $frame->id]);
    Storage::disk('public')->assertMissing($frame->image_path);
});

test('deleting a selection leaves the frames that were not selected alone', function () {
    $dropA = ($this->makeFrame)('drop-a');
    $dropB = ($this->makeFrame)('drop-b');
    $keep  = ($this->makeFrame)('keep');

    $this->delete(route('admin.captured_frames.bulk_destroy'), [
        'ids' => [$dropA->id, $dropB->id],
        'confirm' => 'DELETE',
    ])->assertRedirect(route('admin.captured_frames'));

    $this->assertDatabaseMissing('captured_frames', ['id' => $dropA->id]);
    $this->assertDatabaseMissing('captured_frames', ['id' => $dropB->id]);
    $this->assertDatabaseHas('captured_frames', ['id' => $keep->id]);

    Storage::disk('public')->assertMissing($dropA->image_path);
    Storage::disk('public')->assertMissing($dropB->image_path);
    Storage::disk('public')->assertExists($keep->image_path);
});

test('an empty selection deletes nothing', function () {
    $frame = ($this->makeFrame)('untouched');

    $this->delete(route('admin.captured_frames.bulk_destroy'), ['ids' => [], 'confirm' => 'DELETE'])
        ->assertSessionHasErrors('ids');

    $this->assertDatabaseHas('captured_frames', ['id' => $frame->id]);
    Storage::disk('public')->assertExists($frame->image_path);
});

test('a selection naming a frame that is not there changes nothing', function () {
    $frame = ($this->makeFrame)('safe');

    $this->delete(route('admin.captured_frames.bulk_destroy'), ['ids' => [$frame->id, 999999], 'confirm' => 'DELETE'])
        ->assertSessionHasErrors('ids.1');

    $this->assertDatabaseHas('captured_frames', ['id' => $frame->id]);
});

test('a guest cannot delete frames through the toolbar', function () {
    auth('admin')->logout();
    $frame = ($this->makeFrame)('guarded');

    $this->delete(route('admin.captured_frames.bulk_destroy'), ['ids' => [$frame->id], 'confirm' => 'DELETE'])
        ->assertRedirect();

    $this->assertDatabaseHas('captured_frames', ['id' => $frame->id]);
});

test('bulk delete requires explicit confirmation text', function () {
    $frame = ($this->makeFrame)('needs-confirm');

    $this->delete(route('admin.captured_frames.bulk_destroy'), ['ids' => [$frame->id]])
        ->assertSessionHasErrors('confirm');

    $this->assertDatabaseHas('captured_frames', ['id' => $frame->id]);
});

test('cleanup command previews without deleting unless forced', function () {
    $frame = ($this->makeFrame)('stale');
    $frame->created_at = now()->subDays(60);
    $frame->save();

    $this->artisan('cleanup:frames')->assertSuccessful();
    $this->assertDatabaseHas('captured_frames', ['id' => $frame->id]);

    Storage::disk('public')->assertExists($frame->image_path);
});
