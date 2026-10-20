<?php

use App\Models\RegistrationRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

// TEST: THE STICKER BOX — AND A PASSWORD WITH NO SPACES IN IT.
//
// The sticker number and the coding day live in one card. That card was on
// four pages, each carrying its own copy of the same three rules, and none
// of them said what the number was. It is now ONE labelled component.
//
// The password rule: a password a student TYPES never carries a space —
// the field refuses the character and the server refuses the value. The
// DEFAULT password (the plate number, which can hold one) is not touched by
// that rule, and the login still takes it.

beforeEach(function () {
    Storage::fake('public');
});

function studentWithSticker(): User
{
    $user = User::factory()->create([
        'sr_code' => '23-55511',
        'email'   => '23-55511@g.batstate-u.edu.ph',
    ]);
    Vehicle::factory()->create([
        'user_id'        => $user->id,
        'plate_number'   => 'ABC-1234',
        'vehicle_type'   => 'Motorcycle',
        'sticker_number' => 'S26-123',
    ]);
    RegistrationRequest::create([
        'user_id'   => $user->id,
        'type'      => 'registration',
        'status'    => 'approved',
        'documents' => [],
        'form_data' => [
            'sr_code'        => '23-55511',
            'first_name'     => 'Ana',
            'last_name'      => 'Reyes',
            'gsuite_account' => '23-55511@g.batstate-u.edu.ph',
            'contact_number' => '09171234567',
            'plate_number'   => 'ABC-1234',
            'vehicle_type'   => 'Motorcycle',
        ],
    ]);

    return $user;
}

test('the sticker box is labelled on every student page that shows it', function () {
    $user = studentWithSticker();

    foreach (['dashboard', 'qr.generate', 'vehicle.show', 'renewal.create'] as $route) {
        $page = $this->actingAs($user)->get(route($route))->assertOk();

        $page->assertSee('Sticker Number:', false);
        $page->assertSee('Coding Day:', false);
        $page->assertSee('S26-123', false);
        // ...with the hairline that divides the two.
        $page->assertSee('sr-code-divider', false);
    }
});

test('a password with a space is refused at the first-time setup', function () {
    $user = User::factory()->create(['setup_completed' => false]);

    $this->actingAs($user)
        ->post(route('setup.complete'), [
            'password'              => 'Abcdef1! x',
            'password_confirmation' => 'Abcdef1! x',
            'department'            => 'CICS',
            'photo'                 => UploadedFile::fake()->image('me.jpg'),
        ])
        ->assertSessionHasErrors('password');

    // The same password without the space goes through.
    $this->actingAs($user)
        ->post(route('setup.complete'), [
            'password'              => 'Abcdef1!x',
            'password_confirmation' => 'Abcdef1!x',
            'department'            => 'CICS',
            'photo'                 => UploadedFile::fake()->image('me.jpg'),
        ])
        ->assertSessionHasNoErrors();
});

test('a password with a space is refused at the password reset', function () {
    $user = User::factory()->create(['email' => 'resetme@g.batstate-u.edu.ph']);
    $token = Password::broker()->createToken($user);

    $this->post(route('password.store'), [
        'token'                 => $token,
        'email'                 => $user->email,
        'password'              => 'Abcdef1! x',
        'password_confirmation' => 'Abcdef1! x',
    ])->assertSessionHasErrors('password');
});

test('the password rule says itself out loud where a password is asked for', function () {
    $user = User::factory()->create(['setup_completed' => false]);

    // The first-time setup.
    $this->actingAs($user)->get(route('setup.show'))
        ->assertSee('Password must not contain spaces', false);

    // The password reset.
    $this->get(route('password.reset', 'any-token'))
        ->assertSee('Password must not contain spaces', false);

    // The admin and the guard panels carry the same sentence.
    expect(\App\Rules\StrongPassword::hint())->toContain('Password must not contain spaces');
});

test('the default plate password may still hold a space — the login takes it', function () {
    // A student whose password was never changed still has the plate
    // number, and a plate number can hold a space ("ABC 123"). The
    // no-spaces rule is about the passwords people TYPE; this one is
    // given to them, and the login has to keep taking it.
    $user = User::factory()->create([
        'email'    => '23-55511@g.batstate-u.edu.ph',
        'sr_code'  => '23-55511',
        'password' => Hash::make('ABC 123'),
    ]);

    $this->post(route('login'), [
        'email'    => '23-55511@g.batstate-u.edu.ph',
        'password' => 'ABC 123',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});
