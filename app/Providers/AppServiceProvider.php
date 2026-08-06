<?php

namespace App\Providers;

use App\Models\RegistrationRequest;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

// PROVIDER: APP SERVICE PROVIDER
// Ito ang "startup" ng application — dito naka-register ang mga
// service at pangkalahatang setup. Ang ating dagdag: isang VIEW COMPOSER
// na awtomatikong nagbibigay ng "pendingCount" (bilang ng pending
// applications) sa LAHAT ng admin pages — ito ang red badge sa sidebar.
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
    }
}
