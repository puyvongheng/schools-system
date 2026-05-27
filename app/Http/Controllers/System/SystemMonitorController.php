<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;

use Spatie\Activitylog\Models\Activity;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class SystemMonitorController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:system.monitor.view', only: ['index', 'activityLogs', 'errorIntelligence', 'appEnvironment', 'routesList', 'readme', 'documents', 'failedJobs']),
            new Middleware('permission:system.monitor.edit', only: ['runCommand', 'clearLogs', 'retryJob', 'deleteJob', 'retryAllFailedJobs', 'clearAllFailedJobs', 'deleteErrorLog']),
        ];
    }
    public function index()
    {
        return Inertia::render('System/SystemControl', [
            'stats' => Inertia::defer(fn() => $this->getSystemStats()),
            'logs' => Inertia::defer(fn() => $this->getRecentLogs()),
            'charts' => Inertia::defer(fn() => [
                'activity' => $this->getActivityChartData(),
                'errors' => $this->getErrorDistribution(),
                'db_stats' => $this->getDbStats(),
            ]),
            'recent_users' => Inertia::defer(fn() => \App\Models\User::latest()->take(5)->get(['id', 'name', 'email', 'created_at'])),
            'activity_logs' => Inertia::defer(fn() => $this->getActivityHistory(5)),
            'queue_stats' => Inertia::defer(fn() => $this->getQueueStats()),
        ]);
    }

    public function activityLogs(Request $request)
    {
        $logs = Activity::with('causer')
            ->latest()
            ->paginate(20)
            ->through(fn($activity) => [
                'id' => $activity->id,
                'log_name' => $activity->log_name,
                'description' => $activity->description,
                'causer' => $activity->causer ? $activity->causer->name : 'System',
                'subject_type' => basename($activity->subject_type),
                'subject_id' => $activity->subject_id,
                'properties' => $activity->properties,
                'created_at' => $activity->created_at->format('Y-m-d H:i:s'),
                'created_at_human' => $activity->created_at->diffForHumans(),
            ]);

        return Inertia::render('System/ActivityLogs', [
            'logs' => $logs
        ]);
    }

    public function errorIntelligence(Request $request)
    {
        $allLogs = $this->getRecentLogs(1000); // Fetch more for analysis
        
        $level = $request->input('level');
        if ($level) {
            $allLogs = array_filter($allLogs, fn($log) => $log['level'] === strtoupper($level));
        }

        // Pagination manually for arrays
        $page = $request->input('page', 1);
        $perPage = 15;
        $offset = ($page - 1) * $perPage;
        
        $paginatedLogs = [
            'data' => array_slice($allLogs, $offset, $perPage),
            'current_page' => (int)$page,
            'per_page' => $perPage,
            'total' => count($allLogs),
            'last_page' => ceil(count($allLogs) / $perPage)
        ];

        return Inertia::render('System/ErrorIntelligence', [
            'logs' => $paginatedLogs,
            'filters' => [
                'level' => $level
            ],
            'distribution' => $this->getErrorDistribution()
        ]);
    }

    public function appEnvironment(Request $request)
    {
        return Inertia::render('System/AppEnvironment', [
            'env_stats' => [
                'laravel' => [
                    'version' => app()->version(),
                    'environment' => app()->environment(),
                    'debug' => config('app.debug'),
                    'url' => config('app.url'),
                    'timezone' => config('app.timezone'),
                    'locale' => config('app.locale'),
                ],
                'php' => [
                    'version' => PHP_VERSION,
                    'interface' => php_sapi_name(),
                    'extensions' => get_loaded_extensions(),
                    'memory_limit' => ini_get('memory_limit'),
                    'upload_max_filesize' => ini_get('upload_max_filesize'),
                    'post_max_size' => ini_get('post_max_size'),
                ],
                'cache' => [
                    'default' => config('cache.default'),
                    'session' => config('session.driver'),
                    'queue' => config('queue.default'),
                ],
                'server' => [
                    'software' => $request->server('SERVER_SOFTWARE'),
                    'ip' => $request->server('SERVER_ADDR'),
                    'protocol' => $request->server('SERVER_PROTOCOL'),
                ],
            ]
        ]);
    }

    public function routesList()
    {
        $routes = collect(\Route::getRoutes())->map(function ($route) {
            return [
                'method' => $route->methods()[0],
                'uri' => $route->uri(),
                'name' => $route->getName(),
                'action' => $route->getActionName(),
                'middleware' => $route->middleware(),
            ];
        })->filter(fn($r) => !str_contains($r['uri'], '_debugbar') && !str_contains($r['uri'], 'telescope'));

        return Inertia::render('System/RoutesList', [
            'routes' => $routes->values()
        ]);
    }

    public function readme()
    {
        $path = base_path('README.md');
        $content = File::exists($path) ? File::get($path) : '# No README.md found';
        
        return Inertia::render('System/Readme', [
            'content' => $content
        ]);
    }

    public function documents()
    {
        return Inertia::render('System/Documents');
    }

    protected function getActivityHistory($limit = 20)
    {
        if (!DB::getSchemaBuilder()->hasTable('activity_log')) {
            return [];
        }

        return Activity::with('causer')
            ->latest()
            ->take($limit)
            ->get()
            ->map(function ($activity) {
                return [
                    'id' => $activity->id,
                    'description' => $activity->description,
                    'causer' => $activity->causer ? $activity->causer->name : 'System',
                    'causer_id' => $activity->causer_id,
                    'subject_type' => basename($activity->subject_type),
                    'created_at' => $activity->created_at->diffForHumans(),
                    'properties' => $activity->properties,
                ];
            });
    }

    protected function getQueueStats()
    {
        $stats = [
            'pending' => 0,
            'failed' => 0,
        ];

        try {
            if (DB::getSchemaBuilder()->hasTable('jobs')) {
                $stats['pending'] = DB::table('jobs')->count();
            }
            if (DB::getSchemaBuilder()->hasTable('failed_jobs')) {
                $stats['failed'] = DB::table('failed_jobs')->count();
            }
        } catch (\Exception $e) {}

        return $stats;
    }

    public function runCommand(Request $request)
    {
        $command = $request->input('command');
        
        // Define safe commands
        $safeCommands = [
            'cache:clear' => 'Cache cleared',
            'view:clear' => 'Views cleared',
            'config:clear' => 'Config cleared',
            'route:clear' => 'Routes cleared',
            'optimize' => 'Optimization complete',
        ];

        if (!array_key_exists($command, $safeCommands)) {
            return back()->with('error', 'Unauthorized or unsafe command');
        }

        try {
            Artisan::call($command);
            return back()->with('success', $safeCommands[$command]);
        } catch (\Exception $e) {
            return back()->with('error', 'Command failed: ' . $e->getMessage());
        }
    }

    protected function getSystemStats()
    {
        $free = disk_free_space('/');
        $total = disk_total_space('/');
        $used = $total - $free;

        return [
            'disk_free' => round($free / 1024 / 1024 / 1024, 2) . ' GB',
            'disk_total' => round($total / 1024 / 1024 / 1024, 2) . ' GB',
            'disk_used_percent' => round(($used / $total) * 100, 1),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'environment' => app()->environment(),
            'debug_mode' => config('app.debug'),
            'total_users' => \App\Models\User::count(),
            'active_sessions' => DB::table('sessions')->count(),
        ];
    }

    protected function getActivityChartData()
    {
        // Get login activity (sessions created) over last 7 days
        $data = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->format('Y-m-d');
            // Using last_activity timestamp for approximate activity
            // Since we don't have a 'created_at' in sessions, we look at users created as a proxy for growth
            $data[] = [
                'date' => Carbon::now()->subDays($i)->format('M d'),
                'users' => \App\Models\User::whereDate('created_at', $date)->count(),
            ];
        }
        return $data;
    }

    protected function getErrorDistribution()
    {
        $logs = $this->getRecentLogs(500);
        $distribution = [
            ['type' => 'ERROR', 'value' => 0],
            ['type' => 'WARNING', 'value' => 0],
            ['type' => 'INFO', 'value' => 0],
            ['type' => 'DEBUG', 'value' => 0],
        ];

        foreach ($logs as $log) {
            foreach ($distribution as &$item) {
                if ($item['type'] === $log['level']) {
                    $item['value']++;
                }
            }
        }

        return array_filter($distribution, fn($i) => $i['value'] > 0);
    }

    protected function getDbStats()
    {
        // Map common tables to see row counts
        $tables = ['users', 'sessions', 'tbl_teachers', 'tbl_students'];
        $stats = [];

        foreach ($tables as $table) {
            try {
                if (DB::getSchemaBuilder()->hasTable($table)) {
                    $stats[] = [
                        'table' => $table,
                        'count' => DB::table($table)->count(),
                    ];
                }
            } catch (\Exception $e) {}
        }

        return $stats;
    }

    protected function getRecentLogs($lines = 1000)
    {
        $logPath = storage_path('logs/laravel.log');
        
        if (!File::exists($logPath)) {
            return [];
        }

        $file = file($logPath);
        $data = array_slice($file, -$lines);

        $parsedLogs = [];
        $currentIndex = -1;

        foreach ($data as $line) {
            if (preg_match('/^\[(?P<date>.*)\] (?P<env>\w+)\.(?P<level>\w+): (?P<message>.*)/', $line, $matches)) {
                $parsedLogs[] = [
                    'date' => $matches['date'],
                    'level' => strtoupper($matches['level']),
                    'message' => rtrim($matches['message']),
                ];
                $currentIndex++;
            } else {
                if ($currentIndex >= 0) {
                    $parsedLogs[$currentIndex]['message'] .= "\n" . rtrim($line);
                }
            }
        }

        return array_reverse($parsedLogs);
    }

    public function clearLogs()
    {
        $logPath = storage_path('logs/laravel.log');
        
        if (File::exists($logPath)) {
            File::put($logPath, '');
            return back()->with('success', 'Logs cleared successfully');
        }

        return back()->with('error', 'Log file not found');
    }

    public function failedJobs(Request $request)
    {
        $query = DB::table('failed_jobs')->orderBy('failed_at', 'desc');

        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('connection', 'like', "%{$request->search}%")
                  ->orWhere('queue', 'like', "%{$request->search}%")
                  ->orWhere('payload', 'like', "%{$request->search}%")
                  ->orWhere('exception', 'like', "%{$request->search}%");
            });
        }

        $failedJobs = $query->paginate(15)->withQueryString();

        return Inertia::render('System/FailedJobs', [
            'failedJobs' => $failedJobs,
            'filters' => $request->only('search')
        ]);
    }

    public function retryJob($id)
    {
        try {
            Artisan::call('queue:retry', ['id' => [$id]]);
            return back()->with('success', "Job #{$id} has been retried successfully.");
        } catch (\Exception $e) {
            return back()->with('error', "Failed to retry job: " . $e->getMessage());
        }
    }

    public function deleteJob($id)
    {
        try {
            DB::table('failed_jobs')->where('id', $id)->delete();
            return back()->with('success', "Job #{$id} has been deleted successfully.");
        } catch (\Exception $e) {
            return back()->with('error', "Failed to delete job: " . $e->getMessage());
        }
    }

    public function retryAllFailedJobs()
    {
        try {
            Artisan::call('queue:retry', ['id' => ['all']]);
            return back()->with('success', "All failed jobs have been retried successfully.");
        } catch (\Exception $e) {
            return back()->with('error', "Failed to retry all jobs: " . $e->getMessage());
        }
    }

    public function clearAllFailedJobs()
    {
        try {
            DB::table('failed_jobs')->truncate();
            return back()->with('success', "All failed jobs have been cleared successfully.");
        } catch (\Exception $e) {
            return back()->with('error', "Failed to clear failed jobs: " . $e->getMessage());
        }
    }

    public function deleteErrorLog(Request $request)
    {
        $date = $request->input('date');
        $message = $request->input('message');

        $logPath = storage_path('logs/laravel.log');
        if (!File::exists($logPath)) {
            return back()->with('error', 'Log file not found');
        }

        $lines = file($logPath);
        $newLines = [];
        $deleted = false;

        foreach ($lines as $line) {
            if (str_contains($line, $date) && str_contains($line, $message)) {
                $deleted = true;
                continue;
            }
            $newLines[] = $line;
        }

        if ($deleted) {
            File::put($logPath, implode('', $newLines));
            return back()->with('success', 'Log entry deleted successfully.');
        }

        return back()->with('error', 'Log entry not found.');
    }
}
