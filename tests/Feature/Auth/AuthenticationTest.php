<?php

// TEST: AUTHENTICATION — from Breeze (default tests of login).
// Tests: opening the login page, logging in with correct
// and incorrect credentials, and logging out.
// (Note: in our system, the student can log in
// using either the email OR the sr_code.)

use App\Models\User;
use Illuminate\Routing\Middleware\ThrottleRequests;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create(['setup_completed' => true]);

    $response = $this->post('/login', [
        'email' => $user->sr_code,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create(['setup_completed' => true]);

    $this->post('/login', [
        'email' => $user->sr_code,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect(route('login'));
});

test('three wrong passwords lock the email for 15 minutes', function () {
    $user = User::factory()->create(['setup_completed' => true]);

    for ($i = 0; $i < 3; $i++) {
        $this->post('/login', [
            'email' => $user->sr_code,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    // Even the correct password is now rejected while locked.
    $this->post('/login', [
        'email' => $user->sr_code,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('locked email can sign in again after the lockout expires', function () {
    $user = User::factory()->create(['setup_completed' => true]);

    for ($i = 0; $i < 3; $i++) {
        $this->post('/login', [
            'email' => $user->sr_code,
            'password' => 'wrong-password',
        ]);
    }

    $this->travel(16)->minutes();

    $this->post('/login', [
        'email' => $user->sr_code,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
});

test('a successful login resets the failed-attempt counter', function () {
    // Route-level flood throttle (5/min) disabled here — this test
    // targets the account lockout, not the HTTP throttle.
    $this->withoutMiddleware(ThrottleRequests::class);

    $user = User::factory()->create(['setup_completed' => true]);

    // Two failures, then a success (counter resets)...
    for ($i = 0; $i < 2; $i++) {
        $this->post('/login', [
            'email' => $user->sr_code,
            'password' => 'wrong-password',
        ]);
    }
    $this->post('/login', [
        'email' => $user->sr_code,
        'password' => 'password',
    ]);
    $this->assertAuthenticated();
    $this->post('/logout');

    // ...so two more failures still don't lock the account.
    for ($i = 0; $i < 2; $i++) {
        $this->post('/login', [
            'email' => $user->sr_code,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }
    $this->post('/login', [
        'email' => $user->sr_code,
        'password' => 'password',
    ]);
    $this->assertAuthenticated();
});
