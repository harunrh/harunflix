<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;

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
        // render Laravel's paginator with Bootstrap 5 markup to match the site's
        // Bootstrap styling (default is Tailwind markup, which renders unstyled here)
        Paginator::useBootstrapFive();

        // the live site is served over HTTPS only, so generate https:// links
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
