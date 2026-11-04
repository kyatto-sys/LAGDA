<?php

// ============================================================
// TEST: THE FRAMES PAGES ARE A TIMELINE OF CAPTURES.
//
// The page orders by captured_date + captured_time — when the PHOTO was
// taken — with the newest on top. It used to order by created_at, which is
// when the row reached the server. Those are not the same moment: frames
// synced from the Pi arrive in batches, so an older capture uploaded later
// carried a newer created_at and sat ABOVE a newer capture — the timeline
// ran backwards whenever the upload order differed from the capture order.
//
// Every fixture here therefore pins created_at in the OPPOSITE order to the
// capture moment, so a query that sorts by upload time fails these.
// ============================================================

use App\Models\Admin;
use App\Models\CapturedFrame;
use App\Models\Guard;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

// Every frame id on a page, in the order the page shows them, with the
// duplicates dropped. Both views print each frame twice — once as a table
// row and once as a gallery tile — so the raw matches run the list twice;
// the first pass through is the order being asserted.
function frameOrderIds(string $html): array
{
    preg_match_all('/data-frame-id="(\d+)"/', $html, $matches);

    return array_values(array_unique(array_map('intval', $matches[1])));
}

// Three frames whose UPLOAD order is the exact reverse of their CAPTURE
// order: the oldest photo was uploaded last, the newest uploaded first.
// Sorting by created_at returns oldest-first; the timeline must not.
function frameOrderFixtures(): array
{
    Storage::fake('public');
    foreach (['oldest.jpg', 'middle.jpg', 'newest.jpg'] as $file) {
        Storage::disk('public')->put('frames/' . $file, 'jpeg-bytes');
    }

    $oldest = CapturedFrame::create([
        'camera_name' => 'Gate Camera',
        'image_path' => 'frames/oldest.jpg',
        'captured_date' => now()->subDays(2)->toDateString(),
        'captured_time' => '08:00:00',
    ]);
    $middle = CapturedFrame::create([
        'camera_name' => 'Gate Camera',
        'image_path' => 'frames/middle.jpg',
        'captured_date' => now()->toDateString(),
        'captured_time' => '07:30:00',
    ]);
    $newest = CapturedFrame::create([
        'camera_name' => 'Gate Camera',
        'image_path' => 'frames/newest.jpg',
        'captured_date' => now()->toDateString(),
        'captured_time' => '10:15:00',
    ]);

    // Upload times run the other way: the newest capture reached the
    // server FIRST and the oldest LAST.
    $oldest->forceFill(['created_at' => now()])->save();
    $middle->forceFill(['created_at' => now()->subHours(2)])->save();
    $newest->forceFill(['created_at' => now()->subDay()])->save();

    // newest capture, then the middle one, then the oldest.
    return [$newest->id, $middle->id, $oldest->id];
}

function frameOrderAdmin(): Admin
{
    return Admin::create([
        'name' => 'Timeline Admin',
        'email' => 'timeline@lagda.edu',
        'password' => Hash::make('password'),
    ]);
}

test('the admin frames page runs newest capture first, not newest upload', function () {
    [$newest, $middle, $oldest] = frameOrderFixtures();

    $html = $this->actingAs(frameOrderAdmin(), 'admin')
        ->get(route('admin.captured_frames'))
        ->assertOk()
        ->getContent();

    expect(frameOrderIds($html))->toBe([$newest, $middle, $oldest]);
});

test('the guard frames page runs newest capture first, not newest upload', function () {
    [$newest, $middle, $oldest] = frameOrderFixtures();

    $html = $this->actingAs(Guard::factory()->create(), 'guard')
        ->get(route('guard.frames'))
        ->assertOk()
        ->getContent();

    expect(frameOrderIds($html))->toBe([$newest, $middle, $oldest]);
});

test('the gallery groups the days newest first', function () {
    frameOrderFixtures();

    $html = $this->actingAs(frameOrderAdmin(), 'admin')
        ->get(route('admin.captured_frames'))
        ->assertOk()
        ->getContent();

    $today = now()->format('l, F j, Y');
    $older = now()->subDays(2)->format('l, F j, Y');

    expect($html)->toContain('frame-day-date')
        ->and(strpos($html, $today))->toBeLessThan(strpos($html, $older));
});

test('the poller is handed the same order the page was rendered with', function () {
    [$newest, $middle, $oldest] = frameOrderFixtures();

    // The page and the poller must agree: the poller compares its first id
    // against the first row on screen to decide the list changed, so two
    // orderings would rebuild the gallery every three seconds forever.
    $ids = $this->actingAs(frameOrderAdmin(), 'admin')
        ->getJson(route('admin.captured_frames.poll'))
        ->assertOk()
        ->json('ids');

    expect($ids)->toBe([$newest, $middle, $oldest]);

    $guardIds = $this->actingAs(Guard::factory()->create(), 'guard')
        ->getJson(route('guard.frames.poll'))
        ->assertOk()
        ->json('frames.*.id');

    expect($guardIds)->toBe([$newest, $middle, $oldest]);
});

test('the newest frame on top is the one the poller calls the latest', function () {
    [$newest] = frameOrderFixtures();

    $latest = $this->actingAs(frameOrderAdmin(), 'admin')
        ->getJson(route('admin.captured_frames.poll'))
        ->assertOk()
        ->json('latest_id');

    expect($latest)->toBe($newest);
});
