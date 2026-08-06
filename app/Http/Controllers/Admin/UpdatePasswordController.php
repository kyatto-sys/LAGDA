<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

// CONTROLLER NG ADMIN PASSWORD UPDATE
// Para sa admin page na "Update Password / Account Info".
// Pinapayagan ang admin na: (1) palitan ang display name (username),
// at (2) palitan ang password — pero dapat munang malaman ang LUMANG
// password (ginagamit ang Hash::check para i-verify).
class UpdatePasswordController extends Controller
{
    // AKSIYON: i-save ang binagong username at/o password ng admin.
    public function update(Request $request)
    {
        $admin = auth('admin')->user();

        $request->validate([
            'username'    => 'nullable|string|max:255',
            'new_password' => 'nullable|string|min:8|confirmed',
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
