<?php

namespace App\Http\Controllers\CafesPOS;

use App\Http\Controllers\Controller;
use App\Models\CafesPOS\CafeOrder;
use App\Models\CafesPOS\CafeTable;
use App\Models\CafesPOS\CafeProduct;
use App\Models\CafesPOS\CafePayment;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();

        $revenueToday = CafePayment::whereDate('paid_at', $today)->sum('amount');
        $pendingOrders = CafeOrder::whereIn('status', ['pending', 'preparing'])->count();
        $paidToday = CafeOrder::where('status', 'paid')->whereDate('updated_at', $today)->count();

        $tableStats = [
            'total' => CafeTable::count(),
            'occupied' => CafeTable::where('status', 'occupied')->count(),
            'available' => CafeTable::where('status', 'available')->count(),
        ];

        $recentOrders = CafeOrder::with(['table', 'user', 'items.product'])
            ->orderBy('created_at', 'desc')
            ->take(8)
            ->get();

        $lowStock = CafeProduct::with('stock')
            ->get()
            ->filter(fn($p) => ($p->stock?->qty ?? 0) <= 5)
            ->values();

        return Inertia::render('CafesPOS/Dashboard', [
            'stats' => [
                'revenue_today' => number_format($revenueToday, 2),
                'pending_orders' => $pendingOrders,
                'paid_today' => $paidToday,
                'tables' => $tableStats,
            ],
            'recent_orders' => $recentOrders,
            'low_stock' => $lowStock,
        ]);
    }
}
