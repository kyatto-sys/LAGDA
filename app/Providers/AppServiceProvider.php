<?php

namespace App\Providers;

use App\Helpers\EntryFlag;
use App\Models\CapturedFrame;
use App\Models\DeniedEntry;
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

            // The red badge on "Flagged Entries".

            // It counts what the page behind it will show, across both of its
            // tabs: every flagged entry (each re-entry is its own row, so a
            // student who came back in three times counts three times), plus
            // every refusal the gate has not been shown and cleared, plus every
            // photograph a guard has warned on.
            //
            // It used to count flagged entries alone, which was right when
            // there was nothing else on the page and quietly wrong once there
            // was. A badge that says 2 while the tab behind it opens on 9 is
            // worse than no badge: it teaches an admin that the number is not
            // worth reading.
            //
            // The photo count is of warnings raised, and can run one ahead of
            // the rows on screen if a photo has since been deleted — the page
            // drops those because there is nothing left to look at. Checking
            // every file's existence on every admin page load, to keep a
            // sidebar number exact, is not a trade worth making.
            $view->with('flaggedCount',
                // Gate bypasses are left out with the tab that would show
                // them: the badge is counted off what the page behind it
                // holds, and a badge counting rows the tabs no longer include
                // would be the mismatch this badge exists to avoid.
                EntryLog::where('is_flagged', true)
                    ->where(fn ($q) => $q->whereNull('flag_reason')
                        ->orWhere('flag_reason', '!=', EntryFlag::GATE_BYPASS))
                    ->count()
                + DeniedEntry::outstanding()->count()
                + CapturedFrame::whereNotNull('flagged_at')->count()
            );
        });

        RateLimiter::for('login', function (Request $request) {
            $email = (string) $request->input('email');

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });
    }
}
