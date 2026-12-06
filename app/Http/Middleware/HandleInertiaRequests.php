<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        return [...parent::share($request), 'auth' => fn () => ['user' => $request->user()?->only('id', 'name', 'username', 'role', 'email_verified_at', 'avatar_path'), 'unread' => $request->user()?->unreadNotifications()->count() ?? 0],
            'flash' => fn () => ['success' => $request->session()->get('success'), 'error' => $request->session()->get('error')],
            'myCommunities' => fn () => $request->user()?->communities()->where('active', true)->orderBy('sort_name')->select('communities.id', 'name', 'slug')->limit(10)->get() ?? []];
    }
}
