<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// MIDDLEWARE: ENSURE GUARD IS AUTHENTICATED
// Nagbabantay sa mga guard pages (scan_qr, records, frames).
// Kung ang bumibisita ay HINDI naka-login sa 'guard' guard,
// ire-redirect siya sa guard login page.
class EnsureGuardIsAuthenticated
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::guard('guard')->check()) {
            return redirect()->route('guard.login');
        }

        return $next($request);
    }
}
