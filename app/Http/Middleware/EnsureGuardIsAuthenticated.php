<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
