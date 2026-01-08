<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class SystemHealthService
{
    /* ======================================================
       CPU USAGE 
       ====================================================== */
    public function cpuUsage()
    {
        $os = PHP_OS_FAMILY;

        if ($os === 'Windows') {
            $cpuRaw = shell_exec("wmic cpu get LoadPercentage /value");
            preg_match('/LoadPercentage=(\d+)/', $cpuRaw, $matches);
            return intval($matches[1] ?? 0);
        }

        $load  = sys_getloadavg();
        $cores = intval(shell_exec("nproc 2>/dev/null") ?: 1);

        return round(($load[0] / $cores) * 100, 2);
    }

    /* ======================================================
       MEMORY (RAM)
       ====================================================== */
    public function memoryUsage()
    {
        $os = PHP_OS_FAMILY;

        if ($os === 'Windows') {
            $data = shell_exec("wmic OS get FreePhysicalMemory,TotalVisibleMemorySize /Value");

            preg_match('/FreePhysicalMemory=(\d+)/', $data, $free);
            preg_match('/TotalVisibleMemorySize=(\d+)/', $data, $total);

            $totalMB = intval($total[1]) / 1024;
            $freeMB  = intval($free[1]) / 1024;
            $usedMB  = $totalMB - $freeMB;

            return [
                'total_mb' => round($totalMB, 2),
                'used_mb'  => round($usedMB, 2),
                'free_mb'  => round($freeMB, 2),
                'used_percent' => round(($usedMB / $totalMB) * 100, 2),
            ];
        }

        // Linux
        $meminfo = file('/proc/meminfo');
        $data = [];

        foreach ($meminfo as $line) {
            list($k, $v) = explode(':', $line);
            $data[$k] = filter_var($v, FILTER_SANITIZE_NUMBER_INT);
        }

        $total = $data['MemTotal'] / 1024;
        $free  = $data['MemAvailable'] / 1024;
        $used  = $total - $free;

        return [
            'total_mb' => round($total, 2),
            'used_mb'  => round($used, 2),
            'free_mb'  => round($free, 2),
            'used_percent' => round(($used / $total) * 100, 2),
        ];
    }

    /* ======================================================
       DISK USAGE
       ====================================================== */
    public function diskUsage()
    {
        $os = PHP_OS_FAMILY;
        $drive = $os === 'Windows' ? (getenv("SystemDrive") ?: "C:") : "/";

        $total = disk_total_space($drive);
        $free  = disk_free_space($drive);

        return [
            'drive' => $drive,
            'disk_total_gb' => round($total / 1024 / 1024 / 1024, 2),
            'disk_free_gb'  => round($free / 1024 / 1024 / 1024, 2),
            'disk_used_gb'  => round(($total - $free) / 1024 / 1024 / 1024, 2),
            'disk_used_percent' => round((($total - $free) / $total) * 100, 2),
        ];
    }

    /* ======================================================
       NETWORK
       ====================================================== */
    public function checkNetwork()
    {
        return @fsockopen("8.8.8.8", 53, $errno, $errstr, 1) ? true : false;
    }

    /* ======================================================
       ROUTES SUMMARY
       ====================================================== */
    public function routeSummary()
    {
        $routes = Route::getRoutes();
        $list = [];

        foreach ($routes as $route) {
            $list[] = [
                'uri' => $route->uri(),
                'method' => implode('|', $route->methods()),
                'name' => $route->getName(),
                'action' => $route->getActionName(),
                'middleware' => $route->gatherMiddleware()
            ];
        }

        return [
            'total_routes' => count($routes),
            'routes' => $list
        ];
    }

    /* ======================================================
       ERROR LOG SUMMARY
       ====================================================== */
    public function errorLogInfo()
    {
        $path = storage_path('logs/laravel.log');

        if (!file_exists($path)) {
            return ['exists' => false, 'size_kb' => 0, 'errors' => 0];
        }

        $content = file_get_contents($path);
        preg_match_all('/ERROR/', $content, $match);

        return [
            'exists' => true,
            'size_kb' => round(filesize($path) / 1024, 2),
            'errors' => count($match[0]),
        ];
    }

    /* ======================================================
       DATABASE STATUS
       ====================================================== */
    public function databaseStatus()
    {
        try {
            DB::connection()->getPdo();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /* ======================================================
       DATABASE SIZE
       ====================================================== */
    public function databaseSize()
    {
        $dbName = DB::getDatabaseName();

        $tables = DB::select("
            SELECT table_name AS name,
            ROUND((data_length + index_length)/1024/1024, 2) AS size_mb
            FROM information_schema.TABLES
            WHERE table_schema = '{$dbName}'
        ");

        $total = 0;
        $list = [];

        foreach ($tables as $t) {
            $formatted = $t->size_mb > 1080
                ? round($t->size_mb / 1024, 2) . ' GB'
                : $t->size_mb . ' MB';

            $list[] = [
                'table' => $t->name,
                'size' => $formatted
            ];

            $total += $t->size_mb;
        }

        return [
            'database' => $dbName,
            'total' => $total > 1080 ? round($total / 1024, 2) . ' GB' : $total . ' MB',
            'tables' => $list
        ];
    }

    /* ======================================================
       COMPOSER PACKAGE SUMMARY
       ====================================================== */
    public function composerPackages()
    {
        $lock = base_path('composer.lock');

        if (!file_exists($lock)) {
            return ['exists' => false, 'packages' => []];
        }

        $json = json_decode(file_get_contents($lock), true);

        $prod = $json['packages'] ?? [];
        $dev  = $json['packages-dev'] ?? [];

        $packages = array_merge($prod, $dev);
        $list = [];

        foreach ($packages as $p) {
            $list[] = [
                'name' => $p['name'],
                'version' => $p['version'],
                'dev' => in_array($p, $dev)
            ];
        }

        return [
            'exists' => true,
            'total' => count($packages),
            'packages' => $list
        ];
    }

    /* ======================================================
       CRON / SCHEDULE TASKS
       ====================================================== */
    public function cronTasks()
    {
        $out = shell_exec("php artisan schedule:list");

        if (!$out) return ['enabled' => false];

        return [
            'enabled' => true,
            'tasks' => explode("\n", trim($out))
        ];
    }

    /* ======================================================
       SLOW QUERIES (from logs)
       ====================================================== */
    public function slowQueries()
    {
        $path = storage_path("logs/laravel.log");

        if (!file_exists($path)) return [];

        $content = file_get_contents($path);

        preg_match_all('/Slow query \((\d+ms)\): (.*)/', $content, $matches, PREG_SET_ORDER);

        $arr = [];

        foreach ($matches as $m) {
            $arr[] = [
                'time' => $m[1],
                'query' => $m[2]
            ];
        }

        return $arr;
    }

    /* ======================================================
       UPTIME
       ====================================================== */
    public function uptime()
    {
        $os = PHP_OS_FAMILY;

        if ($os === "Windows") {
            $out = shell_exec("wmic os get lastbootuptime /value");
            preg_match('/LastBootUpTime=(\d+)/', $out, $match);

            if (!isset($match[1])) return "Unknown";

            $boot = substr($match[1], 0, 14);
            $bootAt = Carbon::createFromFormat("YmdHis", $boot);

            return $bootAt->diffForHumans(now(), true);
        }

        return trim(shell_exec("uptime -p") ?: "Unknown");
    }

    /* ======================================================
       APP SIZE
       ====================================================== */
    public function appSize()
    {
        $base = base_path();
        $bytes = 0;

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($base, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $f) {
            if ($f->isFile()) $bytes += $f->getSize();
        }

        $mb = round($bytes / 1024 / 1024, 2);

        return $mb > 1080 ? round($mb / 1024, 2) . " GB" : $mb . " MB";
    }

    /* ======================================================
       PUBLIC STORAGE FOLDER SUMMARY
       ====================================================== */
    public function storagePublicSummary()
    {
        $path = storage_path("app/public");

        if (!is_dir($path)) return [];

        $count = 0;
        $bytes = 0;

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $f) {
            if ($f->isFile()) {
                $count++;
                $bytes += $f->getSize();
            }
        }

        $mb = round($bytes / 1024 / 1024, 2);

        return [
            'total_files' => $count,
            'total_size'  => $mb > 1080 ? round($mb / 1024, 2) . " GB" : $mb . " MB"
        ];
    }

    /* ======================================================
       PUBLIC FOLDERS DETAIL
       ====================================================== */
    public function publicFolderDetails()
    {
        $base = storage_path("app/public");

        if (!is_dir($base)) return [];

        $out = [];

        foreach (scandir($base) as $folder) {
            if ($folder === "." || $folder === "..") continue;

            $full = $base . DIRECTORY_SEPARATOR . $folder;

            if (!is_dir($full)) continue;

            $bytes = 0;
            $count = 0;

            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($full, \RecursiveDirectoryIterator::SKIP_DOTS)
            );

            foreach ($it as $f) {
                if ($f->isFile()) {
                    $count++;
                    $bytes += $f->getSize();
                }
            }

            $mb = round($bytes / 1024 / 1024, 2);

            $out[] = [
                'folder' => $folder,
                'files' => $count,
                'size' => $mb > 1080 ? round($mb / 1024, 2) . " GB" : $mb . " MB"
            ];
        }

        return $out;
    }


    private function formatSize($mb)
    {
        if ($mb > 1080) {
            $gb = round($mb / 1024, 2);
            return $gb . ' GB';
        }

        return $mb . ' MB';
    }

    public function getStorageUsage()
    {
        $path = storage_path();
        $total = disk_total_space($path);
        $free  = disk_free_space($path);
        $used  = $total - $free;
        // Bytes → MB
        $totalMb = round($total / 1024 / 1024, 2);
        $usedMb  = round($used  / 1024 / 1024, 2);
        $freeMb  = round($free  / 1024 / 1024, 2);
        return [



            'total'        => $this->formatSize($totalMb),
            'used'         => $this->formatSize($usedMb),
            'free'         => $this->formatSize($freeMb),
            'used_percent' => round(($used / $total) * 100, 2) . '%',
        ];
    }
}
