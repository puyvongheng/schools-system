<?php

namespace App\Http\Controllers\Educational\Student\Portal;

use App\Http\Controllers\Controller;
use App\Models\Educational\Student\{Student, StudentPayment, StudentRegistration};
use App\Models\Educational\Structure\Subject;
use App\Models\UserInformation\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class StudentPortalController extends Controller
{
    public function studentHome()
    {
        $user = Auth::user();
        if (!$user || !$user->student) {
            abort(403, 'Student access required.');
        }

        $student = $user->student;

        // Financial Stats
        $registrations = StudentRegistration::where('student_id', $student->id)->get();
        $totalPaid = StudentPayment::where('student_id', $student->id)
            ->where('verify_status', 'verified')
            ->sum('amount_paid');

        $totalFinalFee = $registrations->sum('final_fee');
        $totalDebt = max(0, $totalFinalFee - $totalPaid);

        // Wallet
        $wallet = Wallet::where('user_id', $user->id)->first();

        return Inertia::render('students/studentsee', [
            'financials' => [
                'wallet_balance' => (float) ($wallet->balance ?? 0),
                'total_paid' => (float) $totalPaid,
                'total_debt' => (float) $totalDebt,
                'total_fee' => (float) $totalFinalFee,
                'paid_percentage' => $totalFinalFee > 0 ? round(($totalPaid / $totalFinalFee) * 100, 2) : 0
            ],
            'student' => $student->load('userInformation')
        ]);
    }

    public function myPayment(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->student) {
            abort(403, 'Student access required.');
        }

        $payments = StudentPayment::where('student_id', $user->student->id)
            ->with([
                'registration.majorDegreeLevel.major',
                'registration.academicYear',
                'enrollment.curriculum.majorDegreeLevel.major'
            ])
            ->orderBy('payment_date', 'desc')
            ->paginate(10);

        return Inertia::render('students/MyPayment', [
            'payments' => $payments,
            'student' => $user->student->load('userInformation')
        ]);
    }

    public function apiMyPayment()
    {
        $user = Auth::user();
        if (!$user || !$user->student) {
            return response()->json(['error' => 'Student record not found'], 403);
        }

        $student = $user->student;

        $payments = StudentPayment::where('student_id', $student->id)
            ->with([
                'registration.majorDegreeLevel.major',
                'registration.academicYear',
                'enrollment.curriculum.majorDegreeLevel.major'
            ])
            ->orderBy('payment_date', 'desc')
            ->get();

        // Financial Stats
        $registrations = StudentRegistration::where('student_id', $student->id)->get();
        $totalPaid = StudentPayment::where('student_id', $student->id)
            ->where('verify_status', 'verified')
            ->sum('amount_paid');

        $totalFinalFee = $registrations->sum('final_fee');
        $totalDebt = max(0, $totalFinalFee - $totalPaid);

        return response()->json([
            'payments' => $payments->map(fn($p) => [
                'id' => $p->id,
                'amount' => $p->amount_paid,
                'payment_method_name' => $p->payment_method_name ?? 'Bank Transfer',
                'created_at' => $p->payment_date,
                'status' => $p->verify_status,
                'reference' => $p->reference_number
            ]),
            'outstanding_balance' => (float)$totalDebt,
            'total_paid' => (float)$totalPaid,
            'total_fee' => (float)$totalFinalFee,
            'student' => $student->load('userInformation')
        ]);
    }



    public function myTranscript(Request $request)
    {
        $user = auth()->user();
        $student = $user->student;
        if (!$student) {
            return redirect()->back()->with('error', 'Student record not found.');
        }

        $enrollments = $student->enrollments()->with(['curriculum.academicYear', 'curriculum.semester'])->get();

        $academicHistory = $enrollments->map(function ($enrollment) {
            $semester = $enrollment->curriculum->semester;
            $avg = \App\Models\Educational\Score\Score::calculateSemesterAverage($enrollment->id, $semester->id);

            return [
                'academic_year' => $enrollment->curriculum->academicYear->name,
                'semester' => $semester->name,
                'year_level' => $enrollment->curriculum->year_level,
                'average' => $avg,
                'status' => $avg >= 50 ? 'Passed' : 'Needs Improvement'
            ];
        });

        return Inertia::render('students/MyTranscript', [
            'history' => $academicHistory,
            'student' => $student->load('userInformation')
        ]);
    }

    public function apiMyTranscript()
    {
        $user = auth()->user();
        $student = $user->student;
        if (!$student) {
            return response()->json(['error' => 'Student record not found'], 403);
        }

        $enrollments = $student->enrollments()->with(['curriculum.academicYear', 'curriculum.semester'])->get();

        $history = $enrollments->map(function ($enrollment) {
            $semester = $enrollment->curriculum->semester;
            return [
                'id' => $enrollment->id,
                'academic_year' => $enrollment->curriculum->academicYear->name,
                'semester' => $semester->name,
                'year_level' => $enrollment->curriculum->year_level,
                'average' => \App\Models\Educational\Score\Score::calculateSemesterAverage($enrollment->id, $semester->id)
            ];
        });

        return response()->json(['history' => $history]);
    }
}
