<?php

// TEST: PASSWORD UPDATE — from Breeze (default tests).
// Tests changing the password on the Profile page (the current
// password is required, and the new one must be confirmed).

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('password can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/dashboard')
        ->put('/password', [
            'current_password' => 'password',
            'password' => 'N3w-Password!',
            'password_confirmation' => 'N3w-Password!',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/dashboard');

    $this->assertTrue(Hash::check('N3w-Password!', $user->refresh()->password));
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/dashboard')
        ->put('/password', [
            'current_password' => 'wrong-password',
            'password' => 'N3w-Password!',
            'password_confirmation' => 'N3w-Password!',
        ]);

    $response
        ->assertSessionHasErrorsIn('updatePassword', 'current_password')
        ->assertRedirect('/dashboard');
});
