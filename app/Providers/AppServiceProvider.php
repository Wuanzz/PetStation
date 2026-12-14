<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
