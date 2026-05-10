<?php

namespace App\Http\Controllers\lms;

use App\Http\Controllers\Controller;
use App\Models\lms\{LmsBook, LmsBorrow, LmsBookCopy};
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;

class LmsDashboardController extends Controller
{
    public function index()
    {
        $now = Carbon::now();

        $stats = [
            'totalBooks' => LmsBook::count(),
            'totalCopies' => LmsBookCopy::count(),
            'activeBorrows' => LmsBorrow::whereNull('return_date')->count(),
            'overdueBorrows' => LmsBorrow::whereNull('return_date')
                ->where('due_date', '<', $now->toDateString())
                ->count(),
        ];

        $recentBorrows = LmsBorrow::with(['bookCopy.book', 'user.user_information'])
            ->latest()
            ->take(5)
            ->get();

        $popularBooks = LmsBook::withCount('copies')
            ->orderBy('copies_count', 'desc')
            ->take(5)
            ->get();

        return Inertia::render('lms/Dashboard', [
            'stats' => $stats,
            'recentBorrows' => $recentBorrows,
            'popularBooks' => $popularBooks
        ]);
    }
}
