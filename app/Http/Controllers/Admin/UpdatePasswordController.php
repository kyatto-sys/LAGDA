<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Rules\StrongPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

// ADMIN PASSWORD UPDATE CONTROLLER
// For the admin "Update Password / Account Info" page.
// Allows the admin to: (1) change the display name (username),
// and (2) change the password — but the OLD password must be known
// first (Hash::check is used to verify it).
//
// The new password runs through StrongPassword — the SAME rule a student
// meets when they set up their account — so an admin account can never end
// up weaker than a student's.
class UpdatePasswordController extends Controller
{
    // ACTION: save the admin's updated username and/or password.
    public function update(Request $request)
    {
        $admin = auth('admin')->user();

        $request->validate([
            'username'    => 'nullable|string|max:255',
            'new_password' => ['nullable', 'confirmed', StrongPassword::rule()],
        ]);

        if ($request->filled('new_password')) {
            $request->validate([
                'old_password' => 'required|string',
            ]);

            if (!Hash::check($request->old_password, $admin->password)) {
                return back()->withErrors(['old_password' => 'Current password is incorrect.']);
            }

            $admin->update(['password' => Hash::make($request->new_password)]);
        }

        if ($request->filled('username')) {
            $admin->update(['name' => $request->username]);
        }

        return back()->with('success', 'Account updated successfully.');
    }
}
