<?php

namespace App\Providers;

use App\Models\ShortUrl;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('update-short-url', fn (User $user, ShortUrl $shortUrl): bool => $user->id === $shortUrl->user_id);
        Gate::define('delete-short-url', fn (User $user, ShortUrl $shortUrl): bool => $user->id === $shortUrl->user_id);

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('api-login', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }
}
