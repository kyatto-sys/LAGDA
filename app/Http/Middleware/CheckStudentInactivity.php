<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// MIDDLEWARE: CHECK STUDENT INACTIVITY
// Ang middleware ay parang "security guard" na humaharang bago makarating
// ang request sa isang page. Ito ang sumusubaybay sa estudyante:
// kung 10 minutong walang ginagawa, AWTOMATIKONG MAGLOLOG-OUT.
// Sa 9 na minuto, may warning na ipinapakita (flash message) —
// "ikaw ay ma-logout sa X segundo". Matatagpuan ito sa admin pages ng estudyante.
class CheckStudentInactivity
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('web')->check()) {
            $lastActivity = session('last_activity', 0);
            $now = time();
            $elapsed = $now - $lastActivity;

            $timeout = 600; // 10 minutes — kung lampas dito, logout.
            $warningAt = 540; // 9 minutes — paalala lang muna.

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
