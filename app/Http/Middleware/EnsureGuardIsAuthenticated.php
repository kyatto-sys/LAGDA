<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// MIDDLEWARE: ENSURE GUARD IS AUTHENTICATED
// Guards the guard pages (scan_qr, records, frames).
// If the visitor is NOT logged in on the 'guard' guard,
// redirect them to the guard login page.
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
