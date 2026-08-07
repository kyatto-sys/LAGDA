<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// MIDDLEWARE: CHECK STUDENT INACTIVITY
// A middleware is like a "security guard" that blocks before a
// request reaches a page. This one monitors the student:
// if there is no activity for 10 minutes, LOG OUT AUTOMATICALLY.
// At 9 minutes, a warning is shown (flash message) —
// "you will be logged out in X seconds". Used on the student's admin pages.
class CheckStudentInactivity
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('web')->check()) {
            $lastActivity = session('last_activity', 0);
            $now = time();
            $elapsed = $now - $lastActivity;

            $timeout = 600; // 10 minutes — logout if exceeded.
            $warningAt = 540; // 9 minutes — just a reminder.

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
