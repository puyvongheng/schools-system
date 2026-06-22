<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class UpdateUserLastSeen
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();
            $cacheKey = 'user-last-seen-' . $user->id;

            // Only update cache if it's been more than 1 minute to save resources
            // Cache is much faster than Database for 10k+ users
            if (!Cache::has($cacheKey) || now()->diffInMinutes(Cache::get($cacheKey)) >= 1) {
           
            Cache::put($cacheKey, now(), now()->addDays(7));
            }
            
        }

        return $next($request);
    }
}
