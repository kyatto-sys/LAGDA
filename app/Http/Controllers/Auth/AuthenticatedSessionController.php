<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Guard;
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
        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ]);

        $login = trim($request->input('email'));
        $hasAt = str_contains($login, '@');

        if ($hasAt) {
            [$local, $domain] = array_pad(explode('@', $login, 2), 2, '');
            $local = strtolower($local);
            $domain = strtolower($domain);
            $lookup = strtolower($login);
        } else {
            $local = null;
            $domain = null;
            $lookup = $login;
        }

        // Students: SR-code or @g.batstate-u.edu.ph email
        if (! $hasAt || $domain === 'g.batstate-u.edu.ph') {
            $user = User::where('email', $lookup)->orWhere('sr_code', $lookup)->first();

            if (! $user || ! Hash::check($request->password, $user->password)) {
                return back()->withErrors([
                    'email' => 'These credentials do not match our records.',
                ]);
            }

            if (! $user->is_active) {
                return back()->withErrors([
                    'email' => 'Your account has been deactivated. Contact an administrator.',
                ]);
            }

            Auth::guard('admin')->logout();
            Auth::guard('guard')->logout();
            Auth::guard('web')->login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            if (! $user->setup_completed) {
                return redirect()->route('setup.show');
            }

            return redirect()->intended(route('dashboard', absolute: false));
        }

        // Admin: admin@lagda.edu
        if ($domain === 'lagda.edu' && $local === 'admin') {
            $admin = Admin::where('email', $lookup)->first();

            if (! $admin || ! Hash::check($request->password, $admin->password)) {
                return back()->withErrors([
                    'email' => 'Access denied. Invalid admin credentials.',
                ]);
            }

            Auth::guard('web')->logout();
            Auth::guard('guard')->logout();
            Auth::guard('admin')->login($admin);
            $request->session()->regenerate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.dashboard');
        }

        // Guard: guard@lagda.com
        if ($domain === 'lagda.com' && $local === 'guard') {
            $guard = Guard::where('email', $lookup)->first();

            if (! $guard || ! Hash::check($request->password, $guard->password)) {
                return back()->withErrors([
                    'email' => 'Access denied. Invalid guard credentials.',
                ]);
            }

            Auth::guard('web')->logout();
            Auth::guard('admin')->logout();
            Auth::guard('guard')->login($guard);
            $request->session()->regenerate();
            $request->session()->regenerateToken();

                return redirect()->intended(route('guard.records'));
        }

        return back()->withErrors([
            'email' => 'Please sign in with your university email (@g.batstate-u.edu.ph), admin email (admin@lagda.edu), or guard email (guard@lagda.com).',
        ]);
    }

    // ACTION: log out (cancels both sessions — admin and web).
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        Auth::guard('guard')->logout();
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
