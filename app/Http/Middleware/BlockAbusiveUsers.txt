<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\SystemSetting;

class BlockAbusiveUsers
{
    public function handle($request, Closure $next)
    {
        $max = (int) SystemSetting::get('block_after_attempts', 5);
        $block = (int) SystemSetting::get('block_duration_minutes', 30);

        $key = "abuse:" . $request->ip();

        if (RateLimiter::tooManyAttempts($key, $max)) {
            return response()->json([
                'error' => 'Blocked for abuse',
                'retry_after' => RateLimiter::availableIn($key)
            ], 429);
        }

        RateLimiter::hit($key, $block * 60);

        return $next($request);
    }
}
