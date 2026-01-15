<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Educational\MajorDegreeLevel;
use App\Models\Educational\RoomManagement\Room;
use App\Models\Educational\Student;
use App\Models\Educational\StudentPayment;
use App\Models\Educational\Teacher;
use App\Models\Educational\PublicRegister\Applicant;
use Inertia\Inertia;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Optimize Dates: គណនាម្តង ប្រើបានគ្រប់កន្លែង (លឿនជាងហៅ function ក្នុង SQL)
        $startOfYear = now()->startOfYear();
        $endOfYear   = now()->endOfYear();

        // 2. Aggregate Counts: ទាញចំនួនសរុបទាំងអស់ក្នុង Query តែមួយ (លឿនជាងហៅ DB ៥ដង)
        $counts = DB::query()
            ->selectRaw('(SELECT COUNT(*) FROM applicants WHERE status = "pending") as totalNewApplicants')
            ->selectRaw('(SELECT COUNT(*) FROM rooms) as totalRoom')
            ->selectRaw('(SELECT COUNT(*) FROM major_degree_levels) as totalMajorDegreeLevel')
            ->selectRaw('(SELECT COUNT(*) FROM teachers) as totalTeacher')
            ->selectRaw('(SELECT COUNT(*) FROM students) as totalStudents')
            ->first();

        // 3. Payment Stats: ទាញទិន្នន័យលុយ និងចំនួនរង់ចាំ ក្នុង Query តែមួយ
        $paymentStats = StudentPayment::query()
            ->selectRaw("
                SUM(CASE WHEN verify_status = 'verified' THEN amount_paid ELSE 0 END) as verified_amount,
                COUNT(CASE WHEN verify_status = 'pending' THEN 1 END) as pending_count
            ")
            ->whereBetween('created_at', [$startOfYear, $endOfYear])
            ->first();

        // 4. Recent Payments: Select តែ field ដែលចាំបាច់ប៉ុណ្ណោះ
        $recentPayments = StudentPayment::select('id', 'amount_paid', 'transaction_ref', 'payment_method_id', 'payment_date', 'created_at')
            ->with(['paymentMethod:id,name'])
            ->where('verify_status', 'verified')
            ->latest('payment_date')
            ->limit(5) // ប្រើ limit លឿនជាង take
            ->get()
            ->map(fn($p) => [
                'id'      => $p->id,
                'amount'  => $p->amount_paid,
                'invoice' => $p->transaction_ref ?? 'N/A',
                'method'  => $p->paymentMethod->name ?? 'Cash',
                'date'    => Carbon::parse($p->payment_date)->format('d M Y'),
            ]);

        // 5. Recent Applicants: Select តែ field ដែលចាំបាច់
        $recentApplicants = Applicant::select([
            'id',
            'app_no',
            'latin_last_name',   // ត្រកូលអង់គ្លេស
            'latin_first_name',  // ឈ្មោះអង់គ្លេស
            'last_name',         // ត្រកូលខ្មែរ
            'first_name',        // ឈ្មោះខ្មែរ
            'major_degree_level_id',
            'status',
            'created_at'
        ])
            ->with([
            'majorDegreeLevel.major:id,name',
            'majorDegreeLevel.degreeLevel:id,name',
            ])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn($a) => [
                'id'      => $a->id,
                'app_no'  => $a->app_no,

            // ផ្គុំឈ្មោះអង់គ្លេស (Latin Name)
            'name_en' => trim(($a->latin_last_name ?? '') . ' ' . ($a->latin_first_name ?? '')),

            // ផ្គុំឈ្មោះខ្មែរ
            'name_kh' => trim(($a->last_name ?? '') . ' ' . ($a->first_name ?? '')),

                'major'   => $a->majorDegreeLevel?->major?->name,
                'degree'  => $a->majorDegreeLevel?->degreeLevel?->name,
                'status'  => $a->status,
                'date'    => $a->created_at->diffForHumans(),
            ]);


        return Inertia::render('Dashboard/Index', [
            'recentPayments'   => $recentPayments,
            'recentApplicants' => $recentApplicants,

            // Rename 'data' -> 'total' ដើម្បីឱ្យត្រូវនឹង Vue Props
            'total' => [
                'totalNewApplicants'                  => $counts->totalNewApplicants,
                'totalRoom'                           => $counts->totalRoom,
                'totalMajorDegreeLevel'               => $counts->totalMajorDegreeLevel,
                'totalTeacher'                        => $counts->totalTeacher,
                'totalStudents'                       => $counts->totalStudents,
                'totalStudentPaymentVerifiedThisYear' => $paymentStats->verified_amount ?? 0,
                'totalStudentPaymentpendingThisYear'  => $paymentStats->pending_count ?? 0,
            ],
        ]);
    }
}
