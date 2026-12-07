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
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('global-ip', function (Request $request) {
            return Limit::perMinute(60)->by('global-ip:'.($request->ip() ?: 'unknown'));
        });

        $env = (string) config('app.env', 'production');
        $debug = (bool) config('app.debug', false);
        $app = resolve(\Illuminate\Foundation\Application::class);
        if (($debug || in_array($env, ['local', 'testing', 'development'], true)) && $app->routesAreCached()) {
            $cachedRoutesPath = $app->getCachedRoutesPath();
            if (is_string($cachedRoutesPath) && $cachedRoutesPath !== '' && is_file($cachedRoutesPath)) {
                @unlink($cachedRoutesPath);
            }
        }

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
