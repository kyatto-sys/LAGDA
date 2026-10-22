<?php

use App\Models\Admin;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Hash;

// TEST: THE ACCOUNTS LIST READS HIGH TO LOW.
//
// 30, 29, 28 ... down to 1 — the newest account first, so the panel reads
// the same way the sticker numbers do and a row and its sticker always
// agree.

beforeEach(function () {
    $this->admin = Admin::create([
        'name'     => 'Test Admin',
        'email'    => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($this->admin, 'admin');
});

test('the accounts list reads from the highest SR code down', function () {
    foreach (['27-00030', '27-00015', '27-00001'] as $sr) {
        $user = User::factory()->create(['sr_code' => $sr, 'name' => 'Student ' . $sr]);
        Vehicle::factory()->create(['user_id' => $user->id]);
    }

    $html = $this->get(route('admin.manage_accounts'))->assertOk()->getContent();

    $thirty = strpos($html, 'Student 27-00030');
    $fifteen = strpos($html, 'Student 27-00015');
    $one = strpos($html, 'Student 27-00001');

    expect($thirty)->toBeLessThan($fifteen);
    expect($fifteen)->toBeLessThan($one);
});
