<?php

namespace App\Http\Controllers\Guesthouse;

use App\Http\Controllers\Controller;
use App\Models\Guesthouse\GuesthouseBooking;
use App\Models\Guesthouse\GuesthouseInvoice;
use App\Models\Guesthouse\GuesthouseRoom;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function index()
    {
        $last30Days = Carbon::now()->subDays(30);

        // Revenue by day for chart
        $revenueTrend = GuesthouseInvoice::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('SUM(total_amount) as total')
        )
            ->where('created_at', '>=', $last30Days)
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Room performance
        $roomPerformance = GuesthouseRoom::withCount([
            'bookings' => function ($query) {
                $query->where('status', 'completed');
            }
        ])->get()->map(function ($room) {
            return [
                'room_number' => $room->room_number,
                'type' => $room->type,
                'bookings_count' => $room->bookings_count,
                'total_revenue' => $room->bookings->sum(function ($b) {
                    return $b->invoice ? $b->invoice->total_amount : 0;
                })
            ];
        });

        return Inertia::render('Guesthouse/Report', [
            'revenueTrend' => $revenueTrend,
            'roomPerformance' => $roomPerformance,
            'summary' => [
                'total_revenue' => GuesthouseInvoice::sum('total_amount'),
                'total_bookings' => GuesthouseBooking::count(),
            ]
        ]);
    }
}
