<?php

namespace App\Http\Controllers\Dashboard;
use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Orders\{Order, OrderStatus};
use App\Models\Educational\Calendar\{AcademicYear};
use App\Models\Educational\Student\Student;
use App\Models\Payment\Transaction;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Services\SystemHealthService;
use Illuminate\Support\Facades\{Auth, DB, Log};

class DashboardSummaryController extends Controller
{
    protected $sys;

    public function __construct(SystemHealthService $sys)
    {
        $this->sys = $sys;
    }


    public function summary()
    {
        $now = Carbon::now();

        // 👉 Filter only Successful Transactions
            $baseQuery = Transaction::where('status', 'completed')
            ->whereYear('created_at', $now->year)
            ->whereMonth('created_at', $now->month);

        // 👉 ចំណូល (Income = Any operation that adds money to system)
        $monthlyIncome = (clone $baseQuery)
            ->where(function ($q) {
                $q->where('type', 'income')
                    ->orWhereIn('source', ['topup', 'payment', 'refund']);
            })
            ->sum('amount');
        // 👉 ចំណាយ (Expense = money going out)
        $monthlyExpense = (clone $baseQuery)
            ->where(function ($q) {
                $q->where('type', 'expense')
                    ->orWhere('source', 'transfer');
            })
            ->sum('amount');

        // 👉 ចំណូលសុទ្ធ
        $netIncome = $monthlyIncome - $monthlyExpense;

        return response()->json([
            'month'            => $now->format('F Y'),
            'monthly_income'   => $monthlyIncome,
            'monthly_expense'  => $monthlyExpense,
            'net_income'       => $netIncome,
        ]);
    }





    // this for desbord summary 
    public function analyzeProvinceDistribution(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;
        $query = Student::query()
            ->with(['userInformation.birthAddress', 'userInformation.currentAddress'])
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId));
        $students = $query->get();
        // ✅ Group by detected province name
        $provinceCounts = $students
            ->groupBy(function ($student) {
                $address = $student->userInformation?->birthAddress?->address_line1
                    ?? $student->userInformation?->currentAddress?->address_line1
                    ?? null;

                if (!$address) {
                    return 'Unknown Province';
                }

                // 🧩 Detect the last "ខេត្ត ..." pattern from Khmer address
                if (preg_match('/ខេត្ត\s*[^\s,]+/', $address, $matches)) {
                    return trim($matches[0]); // e.g. "ខេត្ត ខេត្តកំពត"
                }

                return 'Unknown Province';
            })
            ->map(function ($group, $provinceName) {
                return [
                    'province' => $provinceName,
                    'count' => $group->count(),
                ];
            })
            ->values();

        return response()->json([
            'data' => $provinceCounts,
            'total_students' => $students->count(),
        ]);
    }








    public function totalBalance()
    {
        $total = \DB::table('wallets')->sum('balance');

        return response()->json([
            'total_balance' => $total
        ]);
    }

    
    public function totalUsers()
    {
        $now = \Carbon\Carbon::now();
    
        $thisMonth = \DB::table('users')
            ->whereYear('created_at', $now->year)
            ->whereMonth('created_at', $now->month)
            ->count();

        // Count users last month
        $lastMonth = \DB::table('users')
            ->whereYear('created_at', $now->subMonth()->year)
            ->whereMonth('created_at', $now->subMonth()->month)
            ->count();


        // Calculate diff %
        if ($lastMonth == 0) {
            $diff = '+100%';
        } else {
            $percent = (($thisMonth - $lastMonth) / $lastMonth) * 100;
            $diff = ($percent >= 0 ? '+' : '') . number_format($percent, 1) . '%';
        }

        // Total users in system
        $total = \DB::table('users')->count();

        return response()->json([
            'total_users' => $total,
            'diff' => $diff
        ]);
    }

    public function onlineUsers()
    {
        $minutes = 5; // online window

        $activeTimestamp = now()->subMinutes($minutes)->timestamp;

        $count = \DB::table('sessions')
            ->where('last_activity', '>=', $activeTimestamp)
            ->whereNotNull('user_id')      // only logged-in users
            ->distinct('user_id')          // prevent double sessions
            ->count('user_id');

        return response()->json([
            'online_users' => $count
        ]);
    }

    public function trafficToday()
    {
        $start = now()->startOfDay()->timestamp;
        $count = \DB::table('sessions')
            ->where('last_activity', '>=', $start)
            ->distinct('id')
            ->count('id');

        return response()->json([
            'traffic_today' => $count
        ]);
    }
    public function trafficThisMonth()
    {
        $start = now()->startOfMonth()->timestamp;

        $count = \DB::table('sessions')
            ->where('last_activity', '>=', $start)
            ->distinct('id')
            ->count('id');

        return response()->json([
            'traffic_month' => $count
        ]);
    }

    public function trafficRealtime()
    {
        $count = \DB::table('sessions')
            ->where('last_activity', '>=', now()->subMinute()->timestamp)
            ->distinct('id')
            ->count('id');

        return response()->json([
            'traffic_realtime' => $count
        ]);
    }

    public function cpuUsage()
    {
        return response()->json([
            'cpu'      => $this->sys->cpuUsage(),
        ]);
    }

    public function memoryUsage()
    {
        return response()->json([
            'memory'      => $this->sys->memoryUsage(),
        ]);
    }



    public function diskUsage()
    {
        return response()->json([
            'disk'      => $this->sys->diskUsage(),

        ]);
    }



    public function systemHealth()
    {
        $os = PHP_OS_FAMILY;

        // ==============================
        // 1️⃣ CPU USAGE
        // ==============================
        if ($os === 'Windows') {
            $cpuRaw = shell_exec("wmic cpu get LoadPercentage /value");
            preg_match('/LoadPercentage=(\d+)/', $cpuRaw, $matches);
            $cpuPercent = intval($matches[1] ?? 0);
        } else {
            $load = sys_getloadavg(); // 1min load
            $cores = intval(shell_exec("nproc 2>/dev/null") ?: 1);
            $cpuPercent = round(($load[0] / $cores) * 100, 2);
        }

        // ==============================
        // 2️⃣ MEMORY (RAM)
        // ==============================
        if ($os === 'Windows') {
            $mem = shell_exec('wmic OS get FreePhysicalMemory,TotalVisibleMemorySize /Value');

            preg_match('/FreePhysicalMemory=(\d+)/', $mem, $free);
            preg_match('/TotalVisibleMemorySize=(\d+)/', $mem, $total);

            $totalRam = intval($total[1]) / 1024;
            $freeRam  = intval($free[1]) / 1024;
            $usedRam  = $totalRam - $freeRam;
            $ramPercent = round(($usedRam / $totalRam) * 100, 2);
        } else {
            $meminfo = file('/proc/meminfo');
            $data = [];
            foreach ($meminfo as $line) {
                list($key, $val) = explode(':', $line);
                $data[$key] = filter_var($val, FILTER_SANITIZE_NUMBER_INT);
            }

            $totalRam = $data['MemTotal'] / 1024;
            $freeRam  = $data['MemAvailable'] / 1024;
            $usedRam  = $totalRam - $freeRam;
            $ramPercent = round(($usedRam / $totalRam) * 100, 2);
        }

        // ==============================
        // 3️⃣ DISK
        // ==============================
        $drive = $os === 'Windows' ? (getenv("SystemDrive") ?: "C:") : "/";

        $diskTotal = disk_total_space($drive);
        $diskFree  = disk_free_space($drive);
        $diskUsedPercent = round((($diskTotal - $diskFree) / $diskTotal) * 100, 2);

        // ==============================
        // 4️⃣ DATABASE STATUS
        // ==============================
        try {
            \DB::connection()->getPdo();
            $dbStatus = "OK";
        } catch (\Exception $e) {
            $dbStatus = "DOWN";
        }

        // ==============================
        // 5️⃣ ACTIVE SESSIONS
        // ==============================
        $activeSessions = \DB::table('sessions')->count();

        // ==============================
        // FINAL RESPONSE
        // ==============================
        return response()->json([
            'cpu_percent' => $cpuPercent,

            'memory' => [
                'total_mb' => round($totalRam, 2),
                'used_mb' => round($usedRam, 2),
                'free_mb' => round($freeRam, 2),
                'used_percent' => $ramPercent
            ],

            'disk' => [
                'drive' => $drive,
                'used_percent' => $diskUsedPercent,
            ],

            'db_status' => $dbStatus,

            'active_sessions' => $activeSessions,
        ]);
    }



    public function errorLogs()
    {
        return response()->json([
            'errors'  => $this->sys->errorLogInfo(),
        ]);
    }

    public function dbStatus()
    {
        return response()->json([
            'database'  => $this->sys->databaseSize(),


            'getStorageUsage'  => $this->sys->getStorageUsage(),
            'routeSummary'  => $this->sys->routeSummary(),
            'storagePublicSummary'  => $this->sys->storagePublicSummary(),
            'dbStatus'  => $this->sys->databaseStatus(),
            'appSize'  => $this->sys->appSize(),
            'publicFolderDetails'  => $this->sys->publicFolderDetails(),

        ]);
    }




 




  






    public function uptime()
    {
        $os = PHP_OS_FAMILY;
        if ($os === 'Windows') {
            $output = shell_exec("wmic os get lastbootuptime /value");
            preg_match('/LastBootUpTime=(\d+)/', $output, $match);
            if (!isset($match[1])) {
                return response()->json([
                    'uptime' => 'Unavailable on Windows'
                ]);
            }
            $bootTime = $match[1];
            // Convert WMIC time to Carbon
            $bootDateString = substr($bootTime, 0, 14); // YmdHis
            $bootAt = \Carbon\Carbon::createFromFormat('YmdHis', $bootDateString);
            $uptimeHuman = $bootAt->diffForHumans(now(), true);

            return response()->json([
                'uptime' => $uptimeHuman,
               
            ]);
        }

        // Linux
        $uptime = trim(shell_exec("uptime -p"));

        if (!$uptime) {
            $raw = file_get_contents('/proc/uptime');
            $seconds = intval(explode(' ', $raw)[0]);
            $uptime = gmdate("H:i:s", $seconds);
        }

        return response()->json([
            'uptime' => $uptime,

        ]);
    }










    // !ecmammes 

    public function ecommerceStats(Request $request)
    {
        $shopId = $request->shop_id;

        $statuses = OrderStatus::orderBy('order')->get();
        $data = [];

        foreach ($statuses as $status) {

            $query = Order::where('order_status_id', $status->id);

            // FILTER BY SHOP
            if ($shopId) {
                $query->whereHas('items.productVariant.product', function ($q) use ($shopId) {
                    $q->where('shop_id', $shopId);
                });
            }

            $data['statuses'][] = [
                'key'   => $status->key,
                'label' => $status->label,
                'color' => $status->color,
                'icon'  => $status->icon,
                'count' => $query->count(),
            ];
        }
        // Orders Today
        $ordersToday = Order::whereDate('created_at', now());
        if ($shopId) {
            $ordersToday->whereHas('items.productVariant.product', fn($q) => $q->where('shop_id', $shopId));
        }
        $data['orders_today'] = $ordersToday->count();

        // Revenue Today
        $revenue = Order::whereDate('created_at', now());
        if ($shopId) {
            $revenue->whereHas('items.productVariant.product', fn($q) => $q->where('shop_id', $shopId));
        }
        $data['revenue_today'] = $revenue->sum('total');

        return response()->json($data);
    }
}

