<?php

namespace App\Providers;

use App\Http\Middleware\EnsureTestingApi;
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
        // API auth rate limits. Automation runs that send a valid X-Testing-Key are exempt,
        // so parallel CI workers logging in many times per minute are not throttled (HTTP 429).
        RateLimiter::for('login', fn (Request $r) => EnsureTestingApi::authorized($r)
            ? Limit::none()
            : Limit::perMinute(20)->by($r->ip()));
        RateLimiter::for('register', fn (Request $r) => EnsureTestingApi::authorized($r)
            ? Limit::none()
            : Limit::perMinute(10)->by($r->ip()));
    }
}
