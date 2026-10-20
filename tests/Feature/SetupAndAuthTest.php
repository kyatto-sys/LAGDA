<?php

// ============================================================
// TEST: SETUP AND AUTH — the student's first-time setup.
// Tests: completing the setup (password + photo + department),
// rejecting an invalid department, uploading a large file, and
// the inactivity timeout (10-minute auto-logout).
// ============================================================

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('student can complete first-time setup', function () {
    $user = User::factory()->create([
        'setup_completed' => false,
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($user);

    $response = $this->post(route('setup.complete'), [
        'password' => 'N3w-Password!',
        'password_confirmation' => 'N3w-Password!',
        'photo' => UploadedFile::fake()->image('photo.jpg'),
        'department' => 'CICS',
    ]);

    $response->assertRedirect(route('dashboard'));
    $response->assertSessionHas('success');

    $user->refresh();
    expect($user->setup_completed)->toBeTrue();
    expect($user->department)->toBe('CICS');
    expect($user->photo)->not->toBeNull();
    expect(Hash::check('N3w-Password!', $user->password))->toBeTrue();
});

test('setup rejects invalid department', function () {
    $user = User::factory()->create(['setup_completed' => false]);
    $this->actingAs($user);

    $this->post(route('setup.complete'), [
        'password' => 'N3w-Password!',
        'password_confirmation' => 'N3w-Password!',
        'photo' => UploadedFile::fake()->image('photo.jpg'),
        'department' => 'INVALID-DEPT',
    ])->assertSessionHasErrors('department');
});

test('setup page redirects when already completed', function () {
    $user = User::factory()->create(['setup_completed' => true]);
    $this->actingAs($user);

    $this->get(route('setup.show'))->assertRedirect(route('dashboard'));
});

test('student can login with sr_code', function () {
    $user = User::factory()->create([
        'sr_code' => '23-31313',
        'password' => Hash::make('password'),
        'setup_completed' => true,
    ]);

    $this->post(route('login'), [
        'email' => '23-31313',
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user, 'web');
});

test('deactivated student cannot login', function () {
    $user = User::factory()->create([
        'sr_code' => '23-41414',
        'password' => Hash::make('password'),
        'is_active' => false,
    ]);

    $this->post(route('login'), [
        'email' => '23-41414',
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest('web');
});

test('student not yet setup is redirected to setup', function () {
    $user = User::factory()->create([
        'sr_code' => '23-51515',
        'password' => Hash::make('password'),
        'setup_completed' => false,
    ]);

    $this->post(route('login'), [
        'email' => '23-51515',
        'password' => 'password',
    ])->assertRedirect(route('setup.show'));
});

test('a student whose setup is unfinished is sent back to the setup from EVERY panel page', function () {
    // The login used to be the only place that asked, and a login is not
    // a lock: type /dashboard into the address bar and the panel answered.
    // Every student page asks now.
    $user = User::factory()->create(['setup_completed' => false]);
    $this->actingAs($user);

    foreach (['dashboard', 'vehicle.show', 'renewal.create', 'qr.generate', 'profile.edit'] as $route) {
        $this->get(route($route))->assertRedirect(route('setup.show'));
    }
});

test('the setup page itself stays reachable while the setup is unfinished', function () {
    $user = User::factory()->create(['setup_completed' => false]);
    $this->actingAs($user);

    $this->get(route('setup.show'))->assertOk();
});

test('once the setup is finished the panel opens', function () {
    $user = User::factory()->create(['setup_completed' => true]);
    Vehicle::factory()->create(['user_id' => $user->id]);
    $this->actingAs($user);

    $this->get(route('dashboard'))->assertOk();
});

test('inactivity middleware times out after 10 minutes', function () {
    $user = User::factory()->create(['setup_completed' => true]);
    $this->actingAs($user);

    // Simulate 11 minutes since last activity
    session(['last_activity' => time() - 660]);

    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('email');
    $this->assertGuest('web');
});
