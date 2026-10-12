<?php

namespace App\Providers;

use App\Models\EntryLog;
use App\Models\RegistrationRequest;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

// PROVIDER: APP SERVICE PROVIDER
// This is the application's "startup" — services and general
// setup are registered here. Our additions: a VIEW COMPOSER
// that automatically provides "pendingCount" (number of pending
// applications) to ALL admin pages — this is the red badge in the sidebar,
// and a LOGIN RATE LIMITER that blocks brute-force password guessing
// (5 attempts per minute per email+IP combination).
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['auth.admin_*', 'admin.edit_record'], function ($view) {
            $view->with('pendingCount', RegistrationRequest::where('status', 'pending')->count());

            // The red badge on "Flagged Entries". It counts the SAME list the
            // page shows — only the latest flagged entry per student per day
            // — so the badge can never disagree with what the admin sees when
            // they open it, and it disappears as soon as the last one is
            // unflagged.
            $view->with('flaggedCount', EntryLog::where('is_flagged', true)
                ->whereRaw('id IN (
                    SELECT MAX(id) FROM entry_logs
                    WHERE is_flagged = 1
                    GROUP BY sr_code, DATE(scanned_at)
                )')
                ->count());
        });

        RateLimiter::for('login', function (Request $request) {
            $email = (string) $request->input('email');

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });
    }
}
