<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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

        Gate::define('manage-orders', fn (User $user): bool => $user->canAccessOrders());
        Gate::define('manage-spa-appointments', fn (User $user): bool => $user->canAccessSpaAppointments());
        Gate::define('view-admin-pets', fn (User $user): bool => $user->canAccessPets());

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
