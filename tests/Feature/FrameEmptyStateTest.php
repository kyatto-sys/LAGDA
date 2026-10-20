<?php

// ============================================================
// TEST: a captured frame with no picture shows NOTHING of itself.
//
// The page kept the database row even when its file was gone: the month
// heading, the day heading and the "1 photo" count were all printed with
// no photo under either. A database copied without storage/app/public —
// the classic fresh localhost — therefore rendered a long list of empty
// dates, the page reading as full when there was nothing on it at all.
//
// Every view is now built from the frames whose file is actually on disk,
// so no file at all means the empty state, the same thing the poller
// already paints when it rebuilds the lists.
// ============================================================

use App\Models\Admin;
use App\Models\CapturedFrame;
use App\Models\Guard;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

// Both frames pages carry a <script> whose strings hold the same class
// names the markup does (the poller rebuilds its tiles from them), so it
// is lifted out before anything is counted or matched.
function framesMarkupOnly(string $html): string
{
    return preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);
}

function frameRowWithoutFile(): CapturedFrame
{
    return CapturedFrame::create([
        'camera_name' => 'Gate Camera',
        'image_path' => 'frames/never-written.jpg',
        'captured_date' => now()->toDateString(),
        'captured_time' => '08:30:00',
    ]);
}

test('a frame row with no file renders the empty state, not a date listing', function () {
    Storage::fake('public');
    frameRowWithoutFile();

    $admin = Admin::create([
        'name' => 'Empty State Admin',
        'email' => 'empty.state@lagda.edu',
        'password' => Hash::make('password'),
    ]);

    $html = framesMarkupOnly(
        $this->actingAs($admin, 'admin')->get(route('admin.captured_frames'))->assertOk()->getContent()
    );

    expect($html)->toContain('No captured frames yet')
        ->and($html)->not->toContain('frame-month')       // the month headings
        ->and($html)->not->toContain('frame-day-count')   // the "1 photo" line
        ->and($html)->not->toContain('data-frame-id');    // and no table row
});

test('the listing comes back the moment the picture exists', function () {
    Storage::fake('public');
    Storage::disk('public')->put('frames/now-there.jpg', 'jpeg-bytes');

    CapturedFrame::create([
        'camera_name' => 'Gate Camera',
        'image_path' => 'frames/now-there.jpg',
        'captured_date' => now()->toDateString(),
        'captured_time' => '08:30:00',
    ]);

    $admin = Admin::create([
        'name' => 'Empty State Admin',
        'email' => 'empty.state@lagda.edu',
        'password' => Hash::make('password'),
    ]);

    $html = framesMarkupOnly(
        $this->actingAs($admin, 'admin')->get(route('admin.captured_frames'))->assertOk()->getContent()
    );

    expect($html)->toContain('frame-day-count')
        ->and($html)->toContain('1 photo')
        ->and($html)->not->toContain('No captured frames yet');
});

test('the guard panel says the same thing: no file, no listing', function () {
    Storage::fake('public');
    frameRowWithoutFile();

    $html = framesMarkupOnly(
        $this->actingAs(Guard::factory()->create(), 'guard')
            ->get(route('guard.frames'))
            ->assertOk()
            ->getContent()
    );

    expect($html)->toContain('No captured frames yet')
        ->and($html)->not->toContain('frame-month')
        ->and($html)->not->toContain('frame-day-count');
});
