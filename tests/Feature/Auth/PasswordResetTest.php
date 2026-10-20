<?php

// TEST: PASSWORD RESET — from Breeze (with some changes we made).
// Tests the forgot-password flow, and ensures that the notification
// sent is OUR custom CustomResetPassword (not the
// default Laravel template).

use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\CustomResetPassword;
use Illuminate\Support\Facades\Notification;

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, CustomResetPassword::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, CustomResetPassword::class, function ($notification) {
        $response = $this->get('/reset-password/'.$notification->token);

        $response->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, CustomResetPassword::class, function ($notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'N3w-Password!',
            'password_confirmation' => 'N3w-Password!',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});

// The reset flow has NO expiry check anywhere in it — no controller, no
// notification, no broker call looks at a vehicle's validity or the
// account's expiration_date. These two pin that contract: a lapsed
// sticker (or a lapsed account) can NEVER be the reason a student does
// not receive their reset link — they need it most at exactly that time.

test('an expired vehicle never blocks the reset link', function () {
    Notification::fake();

    $user = User::factory()->create([
        'expiration_date' => now()->subMonth()->toDateString(),
    ]);
    Vehicle::create([
        'user_id'        => $user->id,
        'plate_number'   => 'EXP-777',
        'vehicle_type'   => 'Car',
        'model'          => 'Vios',
        'color'          => 'Red',
        'status'         => 'approved',
        'sticker_number' => 'S25-777',
        'valid_until'    => now()->subDays(40)->toDateString(),
    ]);

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($user, CustomResetPassword::class);
});

test('a reset asked for by SR code arrives while the vehicle is expired', function () {
    Notification::fake();

    $user = User::factory()->create();
    Vehicle::create([
        'user_id'        => $user->id,
        'plate_number'   => 'EXP-778',
        'vehicle_type'   => 'Motorcycle',
        'model'          => 'Wave',
        'color'          => 'Black',
        'status'         => 'approved',
        'sticker_number' => 'S25-778',
        'valid_until'    => now()->subDays(15)->toDateString(),
    ]);

    $this->post('/forgot-password', ['email' => $user->sr_code])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($user, CustomResetPassword::class);
});
