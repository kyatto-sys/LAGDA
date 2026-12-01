<?php

// ============================================================
// TEST: DAILY MAINTENANCE — the in-app replacement for the server cron.
// The hosting's panel cron never executes, so the first authenticated
// admin request of each day runs cleanup:frames, sticker:remind and a
// queue drain after the response is sent. These cover the guard around
// it: it runs once per day, only for signed-in admins, it leaves frames
// inside the 30-day window alone, and it sends the day's reminders.
// ============================================================

use App\Models\Admin;
use App\Models\CapturedFrame;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();

    $this->admin = Admin::create([
        'name' => 'Maintenance Admin',
        'email' => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($this->admin, 'admin');
});

/**
 * A captured frame whose row is backdated, so cleanup treats it as old.
 * Only created_at matters to the command — captured_date is display-only.
 */
function maintenanceFrame(int $daysAgo): CapturedFrame
{
    $frame = CapturedFrame::create([
        'camera_name'   => 'YOLO Gate Camera',
        'image_path'    => null,
        'captured_date' => now()->subDays($daysAgo)->toDateString(),
        'captured_time' => '08:00:00',
    ]);

    DB::table('captured_frames')->where('id', $frame->id)
        ->update(['created_at' => now()->subDays($daysAgo)]);

    return $frame;
}

test('the first admin request of the day cleans frames older than 30 days', function () {
    $old   = maintenanceFrame(40);
    $fresh = maintenanceFrame(2);

    $this->get(route('admin.dashboard'))->assertOk();

    expect(CapturedFrame::whereKey($old->id)->exists())->toBeFalse()
        ->and(CapturedFrame::whereKey($fresh->id)->exists())->toBeTrue();
});

test('it runs only once per day', function () {
    maintenanceFrame(40);
    $this->get(route('admin.dashboard'))->assertOk();

    // Backdated AFTER the run — the second visit must not clean again.
    $late = maintenanceFrame(40);
    $this->get(route('admin.dashboard'))->assertOk();

    expect(CapturedFrame::whereKey($late->id)->exists())->toBeTrue();
});

test('it sends the sticker reminders for the day', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->create([
        'user_id'     => $user->id,
        'valid_until' => now()->addDays(5)->toDateString(),
    ]);

    $this->get(route('admin.dashboard'))->assertOk();

    expect($vehicle->fresh()->sticker_reminder_sent_at)->not->toBeNull();
});

test('a guest is redirected and never triggers it', function () {
    auth('admin')->logout();

    $old = maintenanceFrame(40);
    $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));

    expect(CapturedFrame::whereKey($old->id)->exists())->toBeTrue();
});
