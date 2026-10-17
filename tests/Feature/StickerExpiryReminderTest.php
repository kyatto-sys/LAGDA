<?php

use App\Mail\StickerExpiryReminderMail;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
});

it('sends a reminder to a student whose sticker expires within 15 days', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'valid_until' => now()->addDays(5)->toDateString(),
    ]);

    $this->artisan('sticker:remind')->assertExitCode(0);

    Mail::assertSent(StickerExpiryReminderMail::class, function ($mail) use ($user) {
        return $mail->hasTo($user->email);
    });

    expect($vehicle->fresh()->sticker_reminder_sent_at)->not->toBeNull();
});

it('does not send when the sticker expires in 16 days', function () {
    $user = User::factory()->create();
    Vehicle::factory()->create([
        'user_id' => $user->id,
        'valid_until' => now()->addDays(16)->toDateString(),
    ]);

    $this->artisan('sticker:remind')->assertExitCode(0);

    Mail::assertNothingSent();
});

it('does not send when the sticker already expired', function () {
    $user = User::factory()->create();
    Vehicle::factory()->create([
        'user_id' => $user->id,
        'valid_until' => now()->subDay()->toDateString(),
    ]);

    $this->artisan('sticker:remind')->assertExitCode(0);

    Mail::assertNothingSent();
});

it('does not double-send on the same day', function () {
    $user = User::factory()->create();
    Vehicle::factory()->create([
        'user_id' => $user->id,
        'valid_until' => now()->addDays(5)->toDateString(),
    ]);

    $this->artisan('sticker:remind')->assertExitCode(0);
    Mail::assertSentCount(1);

    $this->artisan('sticker:remind')->assertExitCode(0);
    Mail::assertSentCount(1);
});

it('sends one mail per student listing all their expiring vehicles', function () {
    $user = User::factory()->create();
    Vehicle::factory()->create([
        'user_id' => $user->id,
        'valid_until' => now()->addDays(5)->toDateString(),
        'sticker_number' => 'S' . now()->format('y') . '-001',
    ]);
    Vehicle::factory()->create([
        'user_id' => $user->id,
        'valid_until' => now()->addDays(8)->toDateString(),
        'sticker_number' => 'S' . now()->format('y') . '-002',
    ]);

    $this->artisan('sticker:remind')->assertExitCode(0);

    Mail::assertSentCount(1);
    Mail::assertSent(StickerExpiryReminderMail::class, function ($mail) {
        return count($mail->vehicles) === 2;
    });
});

it('stops reminding once the sticker is renewed out of the window', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->create([
        'user_id' => $user->id,
        'valid_until' => now()->addDays(5)->toDateString(),
    ]);

    // Renew: move expiry out of the 15-day window
    $vehicle->update(['valid_until' => now()->addDays(30)->toDateString()]);

    $this->artisan('sticker:remind')->assertExitCode(0);

    Mail::assertNothingSent();
});

it('test-sends a sample to the team inbox', function () {
    $this->artisan('sticker:remind', ['--test' => true])->assertExitCode(0);

    Mail::assertSent(StickerExpiryReminderMail::class, function ($mail) {
        return $mail->hasTo('23-64458@g.batstate-u.edu.ph');
    });
});

// THE RENEWAL BUTTON OPENS THE PUBLIC RENEWAL FORM. /renewal sits behind the
// auth middleware, so a student tapping the button from a phone mail app —
// very often signed out — used to land on the login page instead of the
// form the reminder is about. And the date must arrive as real markup: the
// old template put <strong> tags INSIDE a {{ }} string, which Blade escapes,
// so the reader saw the brackets themselves.
it('links to the public renewal form and renders the date as real markup', function () {
    $html = view('emails.sticker_expiry_reminder', [
        'studentName' => 'Test Student',
        'srCode'      => '23-64458',
        'daysLeft'    => 5,
        'lastDay'     => false, // as the mailable computes it: 5 days out is not the last day
        'expiresOn'   => 'October 22, 2026',
        'expiresDay'  => 'Wednesday',
        'vehicles'    => [[
            'sticker' => 'S26-001',
            'plate'   => 'ABC-1234',
            'label'   => 'Motorcycle',
            'expires' => 'October 22, 2026',
        ]],
    ])->render();

    // The public form, not the signed-in page behind auth.
    expect($html)->toContain(route('vehicle.renewal'));
    expect($html)->not->toContain(route('renewal.create'));

    // Bold date as markup the mail client can draw, never escaped brackets.
    expect($html)->toContain('<strong style="color: #8B0000;">October 22, 2026</strong>');
    expect($html)->not->toContain('&lt;strong&gt;');
});