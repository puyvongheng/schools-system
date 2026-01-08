<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\SystemSetting;

class GlobalThrottle
{
    public function handle($request, Closure $next)
    {
        $limit = (int) SystemSetting::get('max_requests_per_minute', 60);
        $key = "global:" . $request->ip();

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return response()->json([
                'error' => 'Too many requests',
                'retry_after' => RateLimiter::availableIn($key)
            ], 429);
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }
}
