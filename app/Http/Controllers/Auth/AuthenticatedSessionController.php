<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Guard;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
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

        // Brute-force guard: 3 wrong passwords on the same email locks
        // it for 15 minutes (keyed by email + IP so one attacker can't
        // lock someone else's account). Auto-releases, no admin needed.
        if ($locked = $this->lockedResponse($request, $lookup)) {
            return $locked;
        }

        // Students: SR-code or @g.batstate-u.edu.ph email
        if (! $hasAt || $domain === 'g.batstate-u.edu.ph') {
            $user = User::where('email', $lookup)->orWhere('sr_code', $lookup)->first();

            if (! $user || ! Hash::check($request->password, $user->password)) {
                if ($failed = $this->registerFailedAttempt($request, $lookup)) {
                    return $failed;
                }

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
            $this->clearFailedAttempts($request, $lookup);

            if (! $user->setup_completed) {
                return redirect()->route('setup.show');
            }

            return redirect()->intended(route('dashboard', absolute: false));
        }

        // Admin: admin@lagda.edu
        if ($domain === 'lagda.edu' && $local === 'admin') {
            $admin = Admin::where('email', $lookup)->first();

            if (! $admin || ! Hash::check($request->password, $admin->password)) {
                if ($failed = $this->registerFailedAttempt($request, $lookup)) {
                    return $failed;
                }

                return back()->withErrors([
                    'email' => 'Access denied. Invalid admin credentials.',
                ]);
            }

            Auth::guard('web')->logout();
            Auth::guard('guard')->logout();
            Auth::guard('admin')->login($admin);
            $request->session()->regenerate();
            $request->session()->regenerateToken();
            $this->clearFailedAttempts($request, $lookup);

            return redirect()->route('admin.dashboard');
        }

        // Guard: guard@lagda.com
        if ($domain === 'lagda.com' && $local === 'guard') {
            $guard = Guard::where('email', $lookup)->first();

            if (! $guard || ! Hash::check($request->password, $guard->password)) {
                if ($failed = $this->registerFailedAttempt($request, $lookup)) {
                    return $failed;
                }

                return back()->withErrors([
                    'email' => 'Access denied. Invalid guard credentials.',
                ]);
            }

            Auth::guard('web')->logout();
            Auth::guard('admin')->logout();
            Auth::guard('guard')->login($guard);
            $request->session()->regenerate();
            $request->session()->regenerateToken();
            $this->clearFailedAttempts($request, $lookup);

                return redirect()->intended(route('guard.records'));
        }

        return back()->withErrors([
            'email' => 'Unrecognized email address. Please sign in with the email designated for your account.',
        ]);
    }

    // Max wrong passwords before the email is temporarily locked.
    private const MAX_LOGIN_ATTEMPTS = 3;

    // How long a locked email stays locked (auto-releases after this).
    private const LOGIN_LOCKOUT_MINUTES = 15;

    // Cache key for one email + IP pair (lowercased so
    // Admin@x and admin@x share the same counter).
    private function loginThrottleKey(Request $request, string $login): string
    {
        return strtolower($login) . '|' . $request->ip();
    }

    // If this email is currently locked, build the error response.
    // Returns null when not locked.
    private function lockedResponse(Request $request, string $login): ?RedirectResponse
    {
        $lockedUntil = Cache::get('login-lock:' . $this->loginThrottleKey($request, $login));

        if ($lockedUntil && now()->lt($lockedUntil)) {
            $mins = (int) ceil(now()->diffInSeconds($lockedUntil) / 60);

            return back()->withErrors([
                'email' => "Too many failed sign-in attempts. Try again in {$mins} minute(s).",
            ]);
        }

        return null;
    }

    // Record one failed password for this email. On hitting the max,
    // lock the email and return the lockout response so the 3rd
    // failure already shows the lock message. Returns null otherwise.
    private function registerFailedAttempt(Request $request, string $login): ?RedirectResponse
    {
        $key = 'login-attempts:' . $this->loginThrottleKey($request, $login);
        $attempts = (int) Cache::get($key, 0) + 1;
        Cache::put($key, $attempts, now()->addMinutes(self::LOGIN_LOCKOUT_MINUTES + 5));

        if ($attempts >= self::MAX_LOGIN_ATTEMPTS) {
            Cache::put(
                'login-lock:' . $this->loginThrottleKey($request, $login),
                now()->addMinutes(self::LOGIN_LOCKOUT_MINUTES),
                now()->addMinutes(self::LOGIN_LOCKOUT_MINUTES + 5)
            );
            Cache::forget($key);

            return back()->withErrors([
                'email' => 'Too many failed sign-in attempts. Try again in ' . self::LOGIN_LOCKOUT_MINUTES . ' minutes.',
            ]);
        }

        return null;
    }

    // A successful login wipes the failure counter + lock for that email.
    private function clearFailedAttempts(Request $request, string $login): void
    {
        $base = $this->loginThrottleKey($request, $login);
        Cache::forget('login-attempts:' . $base);
        Cache::forget('login-lock:' . $base);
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
