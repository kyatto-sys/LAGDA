<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// MIDDLEWARE: REDIRECT IF AUTHENTICATED
// Ito ang kabaliktaran ng una: kung naka-login na ang user at bibisitahin
// pa rin nila ang login/register page, ire-redirect sila sa kanya-kanyang
// tamang page: admin -> admin dashboard, guard -> scan page,
// estudyante -> student dashboard.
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