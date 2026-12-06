<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($user = $request->user()) {
            abort_if($user->disabled || ($user->suspended_until && $user->suspended_until->isFuture()), 403, 'Esta conta está temporariamente indisponível.');
            if (! $user->last_active_at || $user->last_active_at->lt(now()->subMinutes(5))) {
                $user->forceFill(['last_active_at' => now()])->save();
            }
        }

        return $next($request);
    }
}
