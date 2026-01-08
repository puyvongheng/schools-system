<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\SystemSetting;

class CheckSystemHealth
{

    public function handle(Request $request, Closure $next)
    {





        // ========= BOT DETECTION BEFORE SESSION START ========= //
        $userAgent = $request->header('User-Agent', '');
        $bot = $this->isBot($userAgent);

        if ($bot) {
            config(['session.driver' => 'array']); // Prevent session creation

            return response()->json([
                'status'  => "bot_blocked ($bot)",
                'message' => 'Bot traffic detected. Access denied.',
                'agent'   => $userAgent,
            ], 429);
        }
        /* ================================================
           Skip check for favicon
        ================================================= */
        if ($request->is('favicon.ico')) {
            return $next($request);
        }





        /* ================================================
   BOT DETECTION (simple + safe)
================================================ */
        $userAgent = strtolower($request->header('User-Agent', ''));

        $botPatterns = [
            'curl',
            'python',
            'wget',
            'httpclient',
            'scrapy',
            'bot',
            'crawler',
            'spider',
            'scan',
            'node-fetch'
        ];

        // If User-Agent matches a known bot → limit harder
        foreach ($botPatterns as $bot) {
            if (str_contains($userAgent, $bot)) {
                return response()->json([
                    'status'  => 'bot_blocked ',
                    'message' => 'Bot traffic detected. Access denied.',

                ], 429);
            }
        }


        /* ================================================
   RATE LIMIT PER IP (smart)
================================================ */
        /* ============================================
           Rate Limit / Too Many Requests
        ============================================ */
        $ip  = $request->ip();
        $key = "rate:" . $ip;
        if (RateLimiter::tooManyAttempts($key, 20)) {
            return response()->json([
                'status'  => 'rate_limited',
                'message' => 'សូមរង់ចាំបន្តិច… មានការស្នើសុំច្រើនពេក។',
                'retry_after' => RateLimiter::availableIn($key)
            ], 429);
        }

        RateLimiter::hit($key, 10); // 10s cooldown






        $active = cache()->remember('active_users_count', 5, function () {
            // ការគណនាចំនួនអ្នកប្រើប្រាស់សកម្ម នឹងរត់តែម្តងប៉ុណ្ណោះក្នុងរយៈពេល ៥វិនាទី
            // → បន្ថយការផ្ទុកលើ Database យ៉ាងខ្លាំង
        try {
            return DB::table('sessions')
                    ->whereNotNull('user_id')
                    ->distinct()
                    ->count('user_id');
            } catch (\Throwable $e) {
                return 0; 
            }
        });



        /* ================================================
           1) Rate Limit per IP
        ================================================= */
        $limit = (int) SystemSetting::get('max_active_users', 200);

        if ($limit === 0) {
            $limit = 100;
        }
        // !

        $user = auth()->user();
        $canBypass =
            $user &&
            (
                $user->role === 'Admin' ||
                $user->can('promotion') ||
                $user->email === 'vongheng2019@gmail.com'
            );
        if ($canBypass) {
            return $next($request);
        }
        if ($active >= $limit) {
            return response()->json([
                'status'  => 'overload',
                'message' => 'System capacity reached 🥺 please try again later.',
                'active_users' => $active,
                'max_allowed'  => $limit
            ], 429);
        }


        /* ================================================
           2) Active User Count
        ================================================= */
        $active = cache()->remember('active_users_count', 5, function () {
            return DB::table('sessions')
                ->whereNotNull('user_id')
                ->distinct()
                ->count('user_id');
        });

        $limit = (int) SystemSetting::get('max_active_users', 200);
   
        if ($active >= $limit) {
            return response()->json([
                'status'  => 'overload',
                'message' => 'System capacity reached 🥺 please try again later.',
                'active_users' => $active,
                'max_allowed'  => $limit
            ], 429);
        }




        /* ================================================
           3) CPU LOAD PROTECTION
        ================================================= */
        if (function_exists('sys_getloadavg')) {
            $loadAvg = sys_getloadavg()[0];
            // CPU cores
            $cores = intval(shell_exec("nproc 2>/dev/null") ?: 4);
            if ($cores < 1) $cores = 1;

            // convert load -> percentage
            $cpuPercent = round(($loadAvg / $cores) * 100, 2);

            // CPU threshold
            $maxCpu = 85; // block above 85%

            if ($cpuPercent >= $maxCpu) {
                return response()->json([
                    'status'      => 'danger',
                    'message'     => 'Server CPU overloaded 😥',
                    'cpu_percent' => $cpuPercent,
                    'cpu_limit'   => $maxCpu
                ], 503);
            }
        }

        /* ================================================
           4) RAM USAGE PROTECTION
        ================================================= */
        $ram = $this->ramUsage();


        if ($ram['used_percent'] >= 90) {
            return response()->json([
                'status'       => 'danger',
                'message'      => 'Memory usage too high 😥',
             
            ], 503);
        }

        return $next($request);
    }



    private function isBot($ua)
    {
        $ua = strtolower($ua);

        $patterns = [
            'curl',
            'python',
            'wget',
            'httpclient',
            'scrapy',
            'bot',
            'crawler',
            'spider',
            'scan',
            'node-fetch'
        ];

        foreach ($patterns as $p) {
            if (str_contains($ua, $p)) {
                return $p;
            }
        }
        return false;
    }

    /* ======================================================
       RAM USAGE FUNCTION
    ====================================================== */
    private function ramUsage()
    {
        $os = PHP_OS_FAMILY;

        if ($os === 'Windows') {
            $data = shell_exec("wmic OS get FreePhysicalMemory,TotalVisibleMemorySize /Value") ?? '';

            preg_match('/FreePhysicalMemory=(\d+)/', $data, $free);
            preg_match('/TotalVisibleMemorySize=(\d+)/', $data, $total);

            $totalMB = intval($total[1] ?? 0) / 1024;
            $freeMB  = intval($free[1] ?? 0) / 1024;
            $usedMB  = $totalMB - $freeMB;

            return [
                'total_mb'     => round($totalMB, 2),
                'used_mb'      => round($usedMB, 2),
                'free_mb'      => round($freeMB, 2),
                'used_percent' => $totalMB > 0 ? round(($usedMB / $totalMB) * 100, 2) : 0,
            ];
        }

        // Linux
        $meminfo = @file('/proc/meminfo');
        $data = [];

        foreach ($meminfo as $line) {
            [$k, $v] = explode(':', $line);
            $data[$k] = filter_var($v, FILTER_SANITIZE_NUMBER_INT);
        }

        $total = ($data['MemTotal'] ?? 0) / 1024;
        $free  = ($data['MemAvailable'] ?? 0) / 1024;
        $used  = $total - $free;

        return [
            'total_mb'     => round($total, 2),
            'used_mb'      => round($used, 2),
            'free_mb'      => round($free, 2),
            'used_percent' => $total > 0 ? round(($used / $total) * 100, 2) : 0,
        ];
    }




}
