<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
        // Keyed by the actual token in use (Sanctum's current access token
        // for authenticated routes, the raw access_token for the graded
        // /users endpoint) rather than per-user or per-IP, so each token
        // gets its own 60/minute budget. Falls back to IP only for the
        // token-less login/register endpoints.
        RateLimiter::for('per-token', function (Request $request) {
            $key = $request->user()?->currentAccessToken()?->id
                ?? $request->bearerToken()
                ?? $request->query('access_token')
                ?? $request->ip();

            return Limit::perMinute(60)->by((string) $key);
        });

    }
}
