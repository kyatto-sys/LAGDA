<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

        public function store(Request $request): RedirectResponse
        {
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
                if (!Auth::guard('web')->attempt($request->only('email', 'password'), $request->boolean('remember'))) {
                    return back()->withErrors([
                        'email' => 'These credentials do not match our records.',
                    ]);
                }

                $request->session()->regenerate();

                $user = Auth::guard('web')->user();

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

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}