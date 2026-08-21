<?php

// TEST: AUTHENTICATION — from Breeze (default tests of login).
// Tests: opening the login page, logging in with correct
// and incorrect credentials, and logging out.
// (Note: in our system, the student can log in
// using either the email OR the sr_code.)

use App\Models\User;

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
