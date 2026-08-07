<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

// LOGIN CONTROLLER (Authenticated Session) — from Breeze, BUT with
// our additions: it can log in THREE types of users:
// (1) STUDENT — via email or SR code (on the 'web' guard)
// (2) ADMIN — via the admin_login page (on the 'admin' guard)
// (3) GUARD — on a separate guard_login page (handled by Guard\AuthController)
// There are also checks: a deactivated account is not allowed in,
// and a new account (setup not yet complete) is redirected to the setup page.
class AuthenticatedSessionController extends Controller
{
    // Show the student login form.
    public function create(): View
    {
        return view('auth.login');
    }

    // ACTION: process the login (student or admin).
    public function store(Request $request): RedirectResponse
    {
        // Admin login is mixed into the same form (a hidden field tells us which).
        $isAdminLogin = $request->boolean('is_admin_login');

        if ($isAdminLogin) {
            $admin = Admin::where('email', $request->email)->first();

            if (!$admin || !Hash::check($request->password, $admin->password)) {
                return back()->withErrors([
                    'email' => 'Access denied. Invalid admin credentials.',
                ]);
            }

            Auth::guard('web')->logout();
            Auth::guard('admin')->login($admin);
            $request->session()->regenerate();
            $request->session()->regenerateToken();
            $request->session()->forget('url.intended');

            return redirect()->route('admin.dashboard');

        } else {
            $login = $request->input('email');
            $user = User::where('email', $login)->orWhere('sr_code', $login)->first();

            if (!$user || !Hash::check($request->password, $user->password)) {
                return back()->withErrors([
                    'email' => 'These credentials do not match our records.',
                ]);
            }

            Auth::guard('web')->login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            if (!$user->is_active) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors([
                    'email' => 'Your account has been deactivated. Contact an administrator.',
                ]);
            }

            if (!$user->setup_completed) {
                return redirect()->route('setup.show');
            }

            return redirect()->intended(route('dashboard', absolute: false));
        }
    }

    // ACTION: log out (cancels both sessions — admin and web).
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}