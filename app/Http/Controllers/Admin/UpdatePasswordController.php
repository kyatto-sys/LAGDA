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
    // FEEDBACK RULE: every outcome answers back — what was saved is named
    // exactly, and a failed password change says the password was NOT
    // updated (the view renders the error banner). A submit that carries
    // nothing is not a success — it is told so.
    public function update(Request $request)
    {
        $admin = auth('admin')->user();

        $request->validate([
            'username'    => 'nullable|string|max:255',
            'new_password' => ['nullable', 'confirmed', StrongPassword::rule()],
        ]);

        $changingPassword = $request->filled('new_password');
        $changingUsername = $request->filled('username');

        if (!$changingPassword && !$changingUsername) {
            return back()->with('error', 'Nothing was saved — enter a new username or password first.');
        }

        if ($changingPassword) {
            $request->validate([
                'old_password' => 'required|string',
            ]);

            if (!Hash::check($request->old_password, $admin->password)) {
                return back()
                    ->withErrors(['old_password' => 'The current password is incorrect.'])
                    ->with('error', 'Password was NOT updated — the current password you entered is incorrect.');
            }

            $admin->update(['password' => Hash::make($request->new_password)]);
        }

        // Invalidate other admin sessions on password change
        if ($changingPassword) {
            auth('admin')->logout();
            auth('admin')->login($admin);
        }

        if ($changingUsername) {
            $admin->update(['name' => $request->username]);
        }

        // Name exactly what was saved, so the admin is never left guessing
        // whether the password change went through.
        $what = $changingPassword && $changingUsername
            ? 'Username and password'
            : ($changingPassword ? 'Password' : 'Username');

        return back()->with('success', "{$what} updated successfully.");
    }
}
