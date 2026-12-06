<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::define('admin', fn ($user) => $user->isAdmin());
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by(mb_strtolower((string) $r->input('email')).'|'.$r->ip()));
        RateLimiter::for('writing', fn (Request $r) => Limit::perMinute(20)->by($r->user() ? $r->user()->id : $r->ip()));
        RateLimiter::for('messages', fn (Request $r) => Limit::perMinute(15)->by($r->user()->id));
        RateLimiter::for('reports', fn (Request $r) => Limit::perHour(10)->by($r->user()->id));
    }
}
