<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('api', function ($request) {
            $user = $request->user('sanctum');

            return $user
                ? Limit::perMinute(60)->by($user->id)
                : Limit::perMinute(10)->by($request->ip());
        });
    }
}