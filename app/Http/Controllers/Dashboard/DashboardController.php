<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Educational\RoomManagement\Room;
use App\Models\Educational\{Student,StudentPayment,MajorDegreeLevel};

use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\PublicRegister\Applicant;
use Inertia\Inertia;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $year = $request->input('year', now()->year);
        $startOfYear = Carbon::create($year)->startOfYear();
        $endOfYear   = Carbon::create($year)->endOfYear();

        // 1. KPI Counts
        $counts = DB::query()
            ->selectRaw('(SELECT COUNT(*) FROM applicants) as totalApplicants')
            ->selectRaw('(SELECT COUNT(*) FROM applicants WHERE status = "pending") as pendingApplicants')
            ->selectRaw('(SELECT COUNT(*) FROM students) as totalStudents')
            ->selectRaw('(SELECT COUNT(*) FROM teachers) as totalTeacher')
            ->selectRaw('(SELECT COUNT(*) FROM major_degree_levels) as totalMajors')
            ->selectRaw('(SELECT COUNT(*) FROM rooms) as totalRooms')
            ->first();

        $paymentStats = StudentPayment::query()
            ->selectRaw("
                SUM(CASE WHEN verify_status = 'verified' THEN amount_paid ELSE 0 END) as verified_amount,
                COUNT(CASE WHEN verify_status = 'pending' THEN 1 END) as pending_count
            ")
            ->whereYear('payment_date', $year)
            ->first();

        // 2. Monthly Data for Multi-Bar/Area Charts
        $months = collect(range(1, 12))->map(fn($m) => Carbon::create($year, $m, 1)->format('M'));
        
        $monthlyRegistrations = Applicant::selectRaw('MONTH(created_at) as month, COUNT(*) as count')
            ->whereYear('created_at', $year)
            ->groupBy('month')
            ->pluck('count', 'month')
            ->toArray();

        $monthlyRevenue = StudentPayment::selectRaw('MONTH(payment_date) as month, SUM(amount_paid) as total')
            ->where('verify_status', 'verified')
            ->whereYear('payment_date', $year)
            ->groupBy('month')
            ->pluck('total', 'month')
            ->toArray();

        $chartMonthly = [
            'labels' => $months,
            'registrations' => array_values(array_replace(array_fill(1, 12, 0), $monthlyRegistrations)),
            'revenue' => array_values(array_replace(array_fill(1, 12, 0), $monthlyRevenue)),
        ];

        // 3. Major Distribution (Donut Chart)
        $majorStats = MajorDegreeLevel::with('major')
            ->select('major_degree_levels.major_id', DB::raw('count(DISTINCT student_enrollments.student_id) as student_count'))
            ->join('curriculums', 'major_degree_levels.id', '=', 'curriculums.major_degree_level_id')
            ->join('student_enrollments', 'curriculums.id', '=', 'student_enrollments.curriculum_id')
            ->groupBy('major_degree_levels.major_id')
            ->get()
            ->map(fn($m) => [
                'name' => $m->major->name ?? 'Unknown',
                'count' => $m->student_count
            ]);

        // 4. Applicant Status (Pie Chart)
        $applicantStatuses = Applicant::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get();

        // 5. Recent Data
        $recentPayments = StudentPayment::with(['paymentMethod:id,name'])
            ->where('verify_status', 'verified')
            ->latest('payment_date')
            ->limit(5)
            ->get()
            ->map(fn($p) => [
                'id'      => $p->id,
                'amount'  => $p->amount_paid,
                'invoice' => $p->transaction_ref ?? 'N/A',
                'method'  => $p->paymentMethod->name ?? 'Cash',
                'date'    => Carbon::parse($p->payment_date)->format('d M Y'),
            ]);

        $recentApplicants = Applicant::with(['majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn($a) => [
                'id'      => $a->id,
                'app_no'  => $a->app_no,
                'name_kh' => trim(($a->last_name ?? '') . ' ' . ($a->first_name ?? '')),
                'name_en' => trim(($a->latin_last_name ?? '') . ' ' . ($a->latin_first_name ?? '')),
                'major'   => $a->majorDegreeLevel?->major?->name,
                'status'  => $a->status,
                'date'    => $a->created_at->diffForHumans(),
            ]);

        return Inertia::render('Dashboard/Index', [
            'total' => [
                'totalApplicants' => $counts->totalApplicants,
                'pendingApplicants' => $counts->pendingApplicants,
                'totalStudents' => $counts->totalStudents,
                'totalTeacher' => $counts->totalTeacher,
                'totalMajors' => $counts->totalMajors,
                'totalRooms' => $counts->totalRooms,
                'totalRevenue' => $paymentStats->verified_amount ?? 0,
                'pendingPayments' => $paymentStats->pending_count ?? 0,
            ],
            'charts' => [
                'monthly' => $chartMonthly,
                'majors' => $majorStats,
                'applicantStatus' => $applicantStatuses,
            ],
            'recentPayments' => $recentPayments,
            'recentApplicants' => $recentApplicants,
            'filters' => [
                'year' => (int)$year
            ]
        ]);
    }
}
