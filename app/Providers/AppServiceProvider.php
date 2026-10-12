<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Gate::policy(User::class, UserPolicy::class);

        RateLimiter::for('login', function (Request $request): Limit {
            $email = $request->input('email');
            $email = is_string($email) ? Str::transliterate(Str::lower($email)) : '';

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('presence', fn (Request $request): Limit => Limit::perMinute(4)
            ->by('presence|'.$request->user()?->getAuthIdentifier()));

        RateLimiter::for('profile-image', fn (Request $request): Limit => Limit::perMinute(10)
            ->by('profile-image|'.$request->user()?->getAuthIdentifier()));

        RateLimiter::for('profile-password', fn (Request $request): Limit => Limit::perMinute(5)
            ->by('profile-password|'.$request->user()?->getAuthIdentifier()));
    }
}
