<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($r->header('X-User-Id') ?: $r->ip()));
        // Par client : « throttle:5,1 » comptait par IP, celle de la Gateway, donc pour tout le site
        RateLimiter::for('reports', fn (Request $r) => Limit::perMinute(5)->by($r->header('X-User-Id')));
    }
}
