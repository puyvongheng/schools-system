<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Models\SystemSetting;

class CheckSystemCapacity
{
    public function handle(Request $request, Closure $next)
    {
        // Get limit from system settings
        $limit = (int) SystemSetting::get('max_active_users', 200);
        if ($limit <= 0) {
            $limit = 200; // Safe fallback
        }

        // Use cached value instead of DB hit every request
        $active = Cache::remember('active_users_count', 5, function () {
            try {
                return DB::table('sessions')
                    ->whereNotNull('user_id')
                    ->distinct()
                    ->count('user_id');
            } catch (\Throwable $e) {
                return 0; // Prevent crash
            }
        });
        

        if ($active >= $limit) {
            return response()->json([
                'error'         => 'System capacity reached. Try again later.',
                'active_users'  => $active,
                'max_allowed'   => $limit,
            ], 503);
        }

        return $next($request);
    }
}
