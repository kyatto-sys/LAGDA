<?php

use App\Models\Admin;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

// TEST: THE STUDENT'S PHOTO, IN THE ADMIN PANEL.
//
// The photo the student uploads at their first-time setup is the only
// picture the system has of them, and the admin had to look them up by
// name. It now sits beside their name in the accounts list, and heads the
// account's own page.

beforeEach(function () {
    Storage::fake('public');

    $this->admin = Admin::create([
        'name'     => 'Test Admin',
        'email'    => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($this->admin, 'admin');
});

/**
 * An account as the panel sees it: with a vehicle (the list is by vehicle)
 * and an approved registration (the detail page is the account's form).
 */
function accountWithPhoto(?string $photo): User
{
    $user = User::factory()->create(['name' => 'Ana Reyes', 'sr_code' => '23-12345']);
    // 'photo' is not fillable — it is set directly, as the setup does.
    $user->photo = $photo;
    $user->save();

    Vehicle::factory()->create([
        'user_id'      => $user->id,
        'plate_number' => 'ANA-001',
        'vehicle_type' => 'Car',
    ]);

    RegistrationRequest::create([
        'user_id'   => $user->id,
        'type'      => 'registration',
        'status'    => 'approved',
        'documents' => [],
        'form_data' => [
            'first_name' => 'Ana', 'last_name' => 'Reyes',
            'sr_code' => '23-12345',
            'contact_number' => '09171234567',
            'plate_number' => 'ANA-001',
            'vehicle_type' => 'Car',
        ],
    ]);

    return $user;
}

test('the accounts list shows the photo the student uploaded', function () {
    accountWithPhoto('student_photos/ana.jpg');

    $html = $this->get(route('admin.manage_accounts'))->assertOk()->getContent();

    expect($html)->toContain('account-avatar');
    expect(preg_match('/<span class="account-avatar">\s*<img src="[^"]*storage\/student_photos\/ana\.jpg"/', $html))->toBe(1);
});

test('an account with no photo shows its first letter, never a broken image', function () {
    accountWithPhoto(null);

    $html = $this->get(route('admin.manage_accounts'))->assertOk()->getContent();

    expect(preg_match('/<span class="account-avatar">\s*A\s*<\/span>/', $html))->toBe(1);
    // No image tag at all for an account that has no photo.
    expect(preg_match('/<span class="account-avatar">\s*<img/', $html))->toBe(0);
});

test("the account's own page heads with the photo too", function () {
    $user = accountWithPhoto('student_photos/ana.jpg');

    $html = $this->get(route('admin.manage_accounts.show', $user))->assertOk()->getContent();

    expect($html)->toContain('account-avatar--lg');
    expect(preg_match('/<img src="[^"]*storage\/student_photos\/ana\.jpg"/', $html))->toBe(1);
});
