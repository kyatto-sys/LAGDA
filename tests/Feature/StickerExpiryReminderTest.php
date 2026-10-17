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

// THE RENEWAL BUTTON OPENS THE RENEWAL FORM. A student must sign in first
// (the form reads their own vehicles), so the route sits behind auth —
// a guest tap goes to /login and lands back on the form afterwards.
// And the date must arrive as real markup: the old template put <strong>
// tags INSIDE a {{ }} string, which Blade escapes, so the reader saw the
// brackets themselves.
it('links to the renewal form and renders the date as real markup', function () {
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

    // The renewal form itself — sign-in is the only gate in front of it.
    expect($html)->toContain(route('vehicle.renewal'));
    expect($html)->not->toContain(route('renewal.create'));

    // Bold date as markup the mail client can draw, never escaped brackets.
    expect($html)->toContain('<strong style="color: #8B0000;">October 22, 2026</strong>');
    expect($html)->not->toContain('&lt;strong&gt;');

    // The mail says plainly that sign-in comes before the form.
    expect($html)->toContain('You must be signed in to your student account');

    // The header is the website's own header: the gray band's 3px maroon
    // underline and the university tag line students see on every page.
    expect($html)->toContain('border-bottom: 3px solid #8B0000');
    expect($html)->toContain('The National Engineering University');
});

// THE RENEWAL FORM REQUIRES SIGN-IN. It reads the account's own vehicles,
// but the route sat open to guests — the closure called ->vehicles() on a
// null auth()->user(), so a guest (like one tapping the mail button) got
// a 500 instead of the form. Guests now bounce to /login and return here.
it('bounces a guest to the login page instead of a server error', function () {
    $this->get('/vehiclerenewal')->assertRedirect(route('login'));
});

it('shows the renewal form to a signed-in student', function () {
    $user = User::factory()->create();
    Vehicle::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->get('/vehiclerenewal')->assertOk();
});