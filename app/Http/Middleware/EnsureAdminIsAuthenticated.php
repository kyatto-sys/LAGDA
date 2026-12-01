<?php

namespace App\Http\Middleware;

use App\Helpers\DailyMaintenance;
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

        // The server cron never fires on this host, so the daily work it
        // would do (frame cleanup, sticker reminders, queue drain) runs from
        // here instead: registered as a terminating callback, it executes
        // after the response is sent, once per day, without delaying the
        // page itself.
        app()->terminating(fn () => DailyMaintenance::run());

        return $next($request);
    }
}