<?php

use App\Models\Admin;
use App\Models\Guard;
use Illuminate\Support\Facades\Hash;

// Every account that sets a password runs it through StrongPassword, so the
// same password is accepted on the student's setup, the student's profile,
// a password reset, the admin account and the guard account — and a weak one
// is refused on all of them.

test('guard can change their password when it is strong', function () {
    $guard = Guard::factory()->create(['password' => Hash::make('OldPass123!')]);

    $this->actingAs($guard, 'guard')
        ->post(route('guard.password.post'), [
            'current_password' => 'OldPass123!',
            'new_password' => 'NewStrong#2026',
            'new_password_confirmation' => 'NewStrong#2026',
        ])
        ->assertSessionHas('success');

    expect(Hash::check('NewStrong#2026', $guard->fresh()->password))->toBeTrue();
});

test('guard password change refuses a weak password', function () {
    $guard = Guard::factory()->create(['password' => Hash::make('OldPass123!')]);

    // no symbol — the student's own rule would reject this too.
    $this->actingAs($guard, 'guard')
        ->post(route('guard.password.post'), [
            'current_password' => 'OldPass123!',
            'new_password' => 'weakpass1',
            'new_password_confirmation' => 'weakpass1',
        ])
        ->assertSessionHasErrors('new_password');

    // The old password is still the one that works.
    expect(Hash::check('OldPass123!', $guard->fresh()->password))->toBeTrue();
});

test('guard password change needs the correct current password', function () {
    $guard = Guard::factory()->create(['password' => Hash::make('OldPass123!')]);

    $this->actingAs($guard, 'guard')
        ->post(route('guard.password.post'), [
            'current_password' => 'WrongPass123!',
            'new_password' => 'NewStrong#2026',
            'new_password_confirmation' => 'NewStrong#2026',
        ])
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('OldPass123!', $guard->fresh()->password))->toBeTrue();
});

test('admin password change refuses a weak password', function () {
    $admin = Admin::create([
        'name' => 'Test Admin',
        'email' => 'admin@lagda.edu',
        'password' => Hash::make('OldAdmin#1'),
    ]);

    $this->actingAs($admin, 'admin')
        ->post(route('admin.update_password.post'), [
            'old_password' => 'OldAdmin#1',
            'new_password' => 'weakpass1',
            'new_password_confirmation' => 'weakpass1',
        ])
        ->assertSessionHasErrors('new_password');

    expect(Hash::check('OldAdmin#1', $admin->fresh()->password))->toBeTrue();
});

test('admin password change accepts a strong password', function () {
    $admin = Admin::create([
        'name' => 'Test Admin',
        'email' => 'admin@lagda.edu',
        'password' => Hash::make('OldAdmin#1'),
    ]);

    $this->actingAs($admin, 'admin')
        ->post(route('admin.update_password.post'), [
            'old_password' => 'OldAdmin#1',
            'new_password' => 'NewAdmin#2026',
            'new_password_confirmation' => 'NewAdmin#2026',
        ])
        ->assertSessionHas('success');

    expect(Hash::check('NewAdmin#2026', $admin->fresh()->password))->toBeTrue();
});

test('strong password rule needs upper, lower, number and symbol', function () {
    $validator = fn ($value) => validator(
        ['p' => $value],
        ['p' => ['required', \App\Rules\StrongPassword::rule()]]
    )->passes();

    // The rule a student meets on first-time setup.
    expect($validator('Password1!'))->toBeTrue();      // the minimum that passes
    expect($validator('alllower1!'))->toBeFalse();     // no uppercase
    expect($validator('ALLUPPER1!'))->toBeFalse();     // no lowercase
    expect($validator('NoNumbers!'))->toBeFalse();     // no number
    expect($validator('NoSymbol12'))->toBeFalse();     // no symbol
    expect($validator('Sh0rt!'))->toBeFalse();         // under 8 characters
});
