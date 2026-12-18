<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;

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

        // registration limit per IP address, to slow down sign-up spam
        RateLimiter::for('register', function (Request $request) {
            return [
                Limit::perMinute(3)->by($request->ip()),
                Limit::perHour(10)->by($request->ip()),
            ];
        });
    }
}
