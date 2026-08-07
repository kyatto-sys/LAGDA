<?php

namespace App\Providers;

use App\Models\RegistrationRequest;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

// PROVIDER: APP SERVICE PROVIDER
// This is the application's "startup" — services and general
// setup are registered here. Our addition: a VIEW COMPOSER
// that automatically provides "pendingCount" (number of pending
// applications) to ALL admin pages — this is the red badge in the sidebar.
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
