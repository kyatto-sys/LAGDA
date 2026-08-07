<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// MIDDLEWARE: ENSURE ADMIN IS AUTHENTICATED
// Guards all /admin pages. If the visitor is NOT
// logged in on the 'admin' guard, redirect them to the admin login page.
// (Used on the admin route group, not on individual routes.)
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