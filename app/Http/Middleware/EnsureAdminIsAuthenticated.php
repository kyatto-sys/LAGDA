<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// MIDDLEWARE: ENSURE ADMIN IS AUTHENTICATED
// Nagbabantay sa lahat ng /admin pages. Kung ang bumibisita ay HINDI
// naka-login sa 'admin' guard, ire-redirect siya sa admin login page.
// (Ginagamit ito sa route group ng admin, hindi isa-isang route.)
class EnsureAdminIsAuthenticated
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::guard('admin')->check()) {
            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}