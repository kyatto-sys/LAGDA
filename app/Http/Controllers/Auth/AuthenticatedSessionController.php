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

// CONTROLLER NG LOGIN (Authenticated Session) — galing sa Breeze, PERO may
// mga dagdag natin: kaya nitong mag-login ng TATLONG uri ng user:
// (1) STUDENT — via email o SR code (sa 'web' guard)
// (2) ADMIN — via admin_login page (sa 'admin' guard)
// (3) GUARD — sa hiwalay na guard_login page (Guard\AuthController ang humahawak)
// May mga check din: kung deactivated ang account ay bawal pumasok,
// at kung bagong account (hindi pa tapos ang setup) ay i-redirect sa setup page.
class AuthenticatedSessionController extends Controller
{
    // Ipakita ang login form ng estudyante.
    public function create(): View
    {
        return view('auth.login');
    }

    // AKSIYON: i-process ang pag-login (estudyante o admin).
    public function store(Request $request): RedirectResponse
    {
        // Hinaluan ang admin login sa parehong form (isang hidden field ang nagsasabi).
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

    // AKSIYON: mag-logout (kinakansela ang parehong session — admin at web).
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}