<?php

use App\Models\Admin;
use App\Models\User;
use App\Models\Vehicle;

// TEST: EXPIRY BELONGS TO THE VEHICLE — never to the account. When ONE of
// an account's two vehicles has lapsed, the Manage Accounts row must paint
// only that vehicle (its sticker and its date go red, its sibling stays
// neutral) and the student's dashboard must never answer with a
// account-level "expired" banner: users.expiration_date is a stamp set once
// at approval that renewals never move and the gate never consults, so
// treating it as the account's expiry makes a half-valid account look dead.

beforeEach(function () {
    $admin = Admin::create([
        'name'     => 'Test Admin',
        'email'    => 'admin@lagda.edu',
        'password' => Hash::make('admin123'),
    ]);

    $this->actingAs($admin, 'admin');
});

// THE SCENARIO the toggle was built for: one account, two vehicles, only
// one of them past its validity.
function makeHalfLapsedAccount(): User
{
    $user = User::factory()->create(['name' => 'Half Lapsed Rider']);

    Vehicle::create([
        'user_id'         => $user->id,
        'make'            => 'Toyota',
        'model'           => 'Vios',
        'color'           => 'Silver',
        'plate_number'    => 'MIX-901',
        'sticker_number'  => 'S25-901',
        'qr_code'         => 'MIX-901',
        'valid_until'     => now()->subMonths(2)->toDateString(),
    ]);

    Vehicle::create([
        'user_id'         => $user->id,
        'make'            => 'Honda',
        'model'           => 'City',
        'color'           => 'Black',
        'plate_number'    => 'MIX-902',
        'sticker_number'  => 'S26-902',
        'qr_code'         => 'MIX-902',
        'valid_until'     => now()->addMonths(8)->toDateString(),
    ]);

    return $user;
}

test('only the lapsed vehicle is painted in the manage accounts list', function () {
    makeHalfLapsedAccount();

    $page = $this->get(route('admin.manage_accounts'))->assertOk();

    // the expired vehicle: red sticker + red date — the red text is the
    // whole mark now (the clock badge is gone by request).
    $page->assertSee('<span class="is-expired">S25-901</span>', false);
    $page->assertDontSee('expired-badge', false);

    // the valid sibling: neither its sticker nor its date is painted.
    $page->assertDontSee('<span class="is-expired">S26-902</span>', false);
});

test('the expired-vehicles toggle keeps the row readable as a mixed account', function () {
    makeHalfLapsedAccount();

    // the account IS listed (it holds an expired vehicle) and the toggle
    // itself is worded for vehicles, not accounts.
    $this->get(route('admin.manage_accounts', ['view' => 'expired']))
        ->assertOk()
        ->assertSee('Half Lapsed Rider')
        ->assertSee('Expired Vehicles');
});

test("the registration column lists each vehicle's own date", function () {
    $user = User::factory()->create(['name' => 'Two Dates Rider']);
    $first = Vehicle::create([
        'user_id'         => $user->id,
        'make'            => 'Toyota',
        'model'           => 'Vios',
        'color'           => 'Silver',
        'plate_number'    => 'REG-901',
        'sticker_number'  => 'S25-901',
        'qr_code'         => 'REG-901',
        'valid_until'     => now()->subMonths(2)->toDateString(),
    ]);
    $second = Vehicle::create([
        'user_id'         => $user->id,
        'make'            => 'Honda',
        'model'           => 'City',
        'color'           => 'Black',
        'plate_number'    => 'REG-902',
        'sticker_number'  => 'S26-902',
        'qr_code'         => 'REG-902',
        'valid_until'     => now()->addMonths(8)->toDateString(),
    ]);

    // The two vehicles were registered on different days — the old cell
    // showed only the first one's date, hiding the second registration.
    $first->created_at = now()->subMonths(6);
    $first->save();
    $second->created_at = now()->subMonths(1);
    $second->save();

    $page = $this->get(route('admin.manage_accounts'))->assertOk();
    $page->assertSee(now()->subMonths(6)->format('F d, Y'));
    $page->assertSee(now()->subMonths(1)->format('F d, Y'));
});

test('the student dashboard never claims the whole account expired', function () {
    // worst case: the stale account stamp is ALSO past — the old banner
    // used to fire and tell the student their whole registration died.
    $student = User::factory()->create([
        'name'            => 'Mixed Validity Student',
        'expiration_date' => now()->subMonths(3)->toDateString(),
    ]);

    Vehicle::create([
        'user_id'         => $student->id,
        'make'            => 'Suzuki',
        'model'           => 'Swift',
        'color'           => 'White',
        'plate_number'    => 'OKK-950',
        'sticker_number'  => 'S26-950',
        'qr_code'         => 'OKK-950',
        'valid_until'     => now()->addMonths(9)->toDateString(),
    ]);

    Vehicle::create([
        'user_id'         => $student->id,
        'make'            => 'Mitsubishi',
        'model'           => 'Mirage',
        'color'           => 'Red',
        'plate_number'    => 'LAP-951',
        'sticker_number'  => 'S25-951',
        'qr_code'         => 'LAP-951',
        'valid_until'     => now()->subMonths(1)->toDateString(),
    ]);

    $page = $this->actingAs($student)->get('/dashboard')->assertOk();

    // no account-level expiry claim at all...
    $page->assertDontSee('Your registration expired');
    $page->assertDontSee('continue using campus access');

    // ...only the per-vehicle sticker warning, which is true here.
    $page->assertSee('One or more of your vehicle stickers');
});
