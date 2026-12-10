<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/admin';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // POST /api/v1/estimasi (docs/04-API-SPEC.md). IP hanya dipakai di cache, tidak disimpan.
        RateLimiter::for('estimasi', fn (Request $request) => Limit::perMinute(30)->by('estimasi:' . $request->ip()));

        // POST /api/v1/klik (BR-03, NFR-07). IP hanya kunci cache throttle, tidak disimpan ke database.
        RateLimiter::for('klik', fn (Request $request) => Limit::perMinute(30)->by('klik:' . $request->ip()));

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
