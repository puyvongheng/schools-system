<?php

namespace App\Http\Controllers\Guesthouse;

use App\Http\Controllers\Controller;
use App\Models\Guesthouse\GuesthouseBooking;
use App\Models\Guesthouse\GuesthouseRoom;
use App\Models\Guesthouse\GuesthouseInvoice;
use Inertia\Inertia;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();

        $stats = [
            'bookings_today' => GuesthouseBooking::whereDate('created_at', $today)->count(),
            'active_checkins' => GuesthouseBooking::where('status', 'active')->count(),
            'total_rooms' => GuesthouseRoom::count(),
            'available_rooms' => GuesthouseRoom::where('status', 'available')->count(),
            'cleaning_rooms' => GuesthouseRoom::where('status', 'cleaning')->count(),
            'revenue_today' => GuesthouseInvoice::whereDate('created_at', $today)->sum('total_amount'),
            'revenue_month' => GuesthouseInvoice::where('created_at', '>=', $thisMonth)->sum('total_amount'),
        ];

        $recent_activities = GuesthouseBooking::with(['guest', 'room'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return Inertia::render('Guesthouse/Dashboard', [
            'stats' => $stats,
            'recent_activities' => $recent_activities
        ]);
    }
}
