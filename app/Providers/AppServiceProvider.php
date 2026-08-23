<?php

namespace App\Providers;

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
        View::composer('auth.admin_*', function ($view) {
            $view->with('pendingCount', RegistrationRequest::where('status', 'pending')->count());
        });

        RateLimiter::for('login', function (Request $request) {
            $email = (string) $request->input('email');

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });
    }
}
