<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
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
        RateLimiter::for('iot', function (Request $request): Limit {
            $key = $request->header('X-Device-UID') ?? $request->ip();

            return Limit::perMinute(120)->by('iot:'.$key);
        });
    }
}
