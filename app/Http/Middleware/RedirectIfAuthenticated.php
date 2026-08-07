<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// MIDDLEWARE: REDIRECT IF AUTHENTICATED
// The opposite of the previous one: if the user is already logged in and still visits
// the login/register page, redirect them to their respective
// correct page: admin -> admin dashboard, guard -> scan page,
// student -> student dashboard.
class RedirectIfAuthenticated
{
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                if ($guard === 'admin') {
                    return redirect()->route('admin.dashboard');
                }
                if ($guard === 'guard') {
                    return redirect()->route('guard.scan_qr');
                }
                return redirect()->route('dashboard');
            }
        }

        return $next($request);
    }
}