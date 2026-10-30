<?php

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
use App\Rules\StrongPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

// GUARD PASSWORD CONTROLLER
// Lets the guard on shift change their own display name and password from
// inside the guard panel — the guard equivalent of the admin's
// "Update Password" page.
//
// The CURRENT password must be typed first (Hash::check verifies it), and
// the new one runs through StrongPassword: the SAME rule a student meets
// when they set up their account, so no panel can end up weaker than
// another.
class PasswordController extends Controller
{
    // ACTION: show the "Update Account" form.
    public function edit()
    {
        return view('auth.guard_password');
    }

    // ACTION: save the guard's updated name and/or password.
    // SAME FEEDBACK RULE as the admin's Update Password page: every outcome
    // answers back — what was saved is named exactly, and a failed password
    // change says the password was NOT updated. A submit that carries
    // nothing is not a success — it is told so.
    public function update(Request $request)
    {
        $guard = auth('guard')->user();

        $request->validate([
            'name'         => 'nullable|string|max:255',
            'new_password' => ['nullable', 'confirmed', StrongPassword::rule()],
        ]);

        $changingPassword = $request->filled('new_password');
        $changingName     = $request->filled('name');

        if (!$changingPassword && !$changingName) {
            return back()->with('error', 'Nothing was saved — enter a new name or password first.');
        }

        if ($changingPassword) {
            $request->validate([
                'current_password' => 'required|string',
            ]);

            if (!Hash::check($request->current_password, $guard->password)) {
                return back()->withErrors([
                    'current_password' => 'The current password is incorrect.',
                ])->with('error', 'Password was NOT updated — the current password you entered is incorrect.');
            }

            // A guard must not stay signed in on a password somebody else
            // now knows, so the change drops the other sessions.
            $guard->update(['password' => Hash::make($request->new_password)]);
            auth('guard')->logout();
            auth('guard')->login($guard);
        }

        if ($changingName) {
            $guard->update(['name' => $request->name]);
        }

        // Name exactly what was saved, so the guard is never left guessing
        // whether the password change went through.
        $what = $changingPassword && $changingName
            ? 'Name and password'
            : ($changingPassword ? 'Password' : 'Name');

        return back()->with('success', "{$what} updated successfully.");
    }
}