<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;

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

        // @tmdbRating($movie) prints the TMDB score, or "New" when nobody has voted yet
        Blade::directive('tmdbRating', fn ($item) => "<?php echo e(\\App\\Support\\TmdbRating::format($item)); ?>");

        // registration limit per IP address, to slow down sign-up spam
        RateLimiter::for('register', function (Request $request) {
            return [
                Limit::perMinute(3)->by($request->ip()),
                Limit::perHour(10)->by($request->ip()),
            ];
        });
    }
}
