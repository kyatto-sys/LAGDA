<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckStudentInactivity
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('web')->check()) {
            $lastActivity = session('last_activity', 0);
            $now = time();
            $elapsed = $now - $lastActivity;

            $timeout = 600; // 10 minutes
            $warningAt = 540; // 9 minutes

            if ($lastActivity > 0 && $elapsed >= $timeout) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'Your session has expired due to inactivity. Please log in again.',
                ]);
            }

            if ($lastActivity > 0 && $elapsed >= $warningAt) {
                session()->flash('inactivity_warning', true);
                session()->flash('inactivity_seconds', $timeout - $elapsed);
            }

            session(['last_activity' => $now]);
        }

        return $next($request);
    }
}
