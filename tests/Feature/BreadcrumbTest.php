<?php

use App\Models\Admin;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Hash;

// TEST: THE BREADCRUMB SAYS WHICH WAY IS BACK.
//
// It was a row of 13px text with a single '›' between the parts, which
// read like a typo rather than a path — and nothing on the page said
// which way led back to the dashboard. New users got stuck on exactly
// that question.
//
// Now the first link carries a left arrow inside a button you can see,
// the separator is a real chevron, and the type is big enough to read.

beforeEach(function () {
    $this->admin = Admin::create([
        'name'     => 'Test Admin',
        'email'    => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
});

test('the student breadcrumb shows a way back to the dashboard', function () {
    $user = User::factory()->create(['sr_code' => '23-55511']);
    Vehicle::factory()->create([
        'user_id'        => $user->id,
        'plate_number'   => 'ABC-1234',
        'vehicle_type'   => 'Motorcycle',
        'sticker_number' => 'S26-123',
    ]);

    foreach (['vehicle.show', 'renewal.create', 'qr.generate'] as $route) {
        $page = $this->actingAs($user)->get(route($route))->assertOk();

        // The way back is a button, not a word.
        $page->assertSee('class="breadcrumb-back"', false);
        $page->assertSee('fa-arrow-left', false);
        // The separator is a real chevron, not a stray character.
        $page->assertSee('fa-chevron-right', false);
        // And it links to the dashboard.
        $page->assertSee('href="' . route('dashboard') . '"', false);
    }
});

test('the admin breadcrumb shows a way back to its list', function () {
    $this->actingAs($this->admin, 'admin');

    $req = RegistrationRequest::create([
        'user_id'   => null,
        'type'      => 'registration',
        'status'    => 'pending',
        'form_data' => [
            'sr_code'        => '23-77777',
            'first_name'     => 'Juan',
            'last_name'      => 'Cruz',
            'gsuite_account' => 'juan.cruz@g.batstate-u.edu.ph',
            'plate_number'   => 'ILY143',
            'vehicle_type'   => 'Motorcycle',
        ],
    ]);

    $page = $this->get(route('admin.verify_detail', $req->id))->assertOk();

    $page->assertSee('class="breadcrumb-back"', false);
    $page->assertSee('fa-arrow-left', false);
    $page->assertSee('fa-chevron-right', false);
    $page->assertSee('href="' . route('admin.verify_document') . '"', false);
});
