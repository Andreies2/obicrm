<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TrackUserPresence
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($user = $request->user()) {
            if (! Cache::has("user_online_throttle_{$user->id}")) { Cache::put("user_online_throttle_{$user->id}", 1, 20); Cache::put("user_online_{$user->id}", true, now()->addSeconds(25));
            Cache::forever("user_last_seen_{$user->id}", now()->timestamp); }
        }

        return $next($request);
    }
}