<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

// វាការពារ website បងពី៖
//todo ✔ spam
//todo ✔ brute-force
//todo ✔ bot attack
//todo  ✔ DDOS scale តូច
//todo  ✔ abuse API


class DynamicRateLimit
{
    public function handle($request, Closure $next, $maxAttempts = 30, $decay = 60)
    {
        // Clean and stable key for Rate Limiting
        $key = 'rate:' . $request->ip() . ':' . Str::slug($request->route()->getName() ?? $request->path());

        // Check limit
        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return response()->json([
                'error'       => 'Rate limit exceeded',
                'retry_after' => RateLimiter::availableIn($key)
            ], 429);
        }

        // Hit limiter
        RateLimiter::hit($key, $decay); // decay = seconds until reset

        return $next($request);
    }
}
