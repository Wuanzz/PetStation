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
        // The serverless PHP origin may see HTTP even when the public request uses HTTPS.
        if (str_starts_with((string) config('app.url'), 'https://') || config('app.vercel', false)) {
            URL::forceScheme('https');
        }

        RateLimiter::for('cron-expire', fn () => Limit::perMinute(3)->by('cron-expire'));
        if (! $this->app->routesAreCached()) {
            require base_path('routes/cron.php');
        }

        RateLimiter::for('chat', function (Request $request): array {
            $identity = $request->user()
                ? 'user:'.$request->user()->getAuthIdentifier()
                : 'session:'.$request->session()->getId();
            $key = hash('sha256', $identity.'|'.$request->ip());

            return [
                Limit::perMinute(12)->by($key),
                Limit::perDay(120)->by($key),
            ];
        });
    }
}
