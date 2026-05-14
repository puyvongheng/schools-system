<?php

namespace App\Http\Controllers\Educational\Student\Registration;

use App\Http\Controllers\Controller;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Student\StudentPayment;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\TuitionFee\TuitionFee;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class StudentBillingController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:finance.payments.view', only: ['index', 'getTuitionFee']),
            new Middleware('permission:finance.payments.edit', only: ['enroll', 'pay']),
        ];
    }
    /**
     * Display the billing and enrollment management page.
     */
    public function index(Request $request)
    {
        $studentId = $request->student_id;
        $student = null;
        $enrollments = [];

        // Fetch students for the table
        $query = Student::with(['userInformation', 'academicYear', 'generation', 'activeScholarship.scholarship']);
        
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('code', 'like', "%{$search}%")
                ->orWhereHas('userInformation', function($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%");
                });
        }

        $allStudents = $query->paginate(10)->withQueryString();

        if ($studentId) {
            $student = Student::with(['userInformation', 'academicYear', 'generation', 'activeScholarship.scholarship'])
                ->findOrFail($studentId);
            
            $enrollments = StudentEnrollment::with(['curriculum.majorDegreeLevel.major', 'academicYear', 'semester', 'payments'])
                ->where('student_id', $studentId)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return Inertia::render('Educational/Billing/Index', [
            'student' => $student,
            'enrollments' => $enrollments,
            'allStudents' => $allStudents,
            'academicYears' => AcademicYear::all(),
            'semesters' => Semester::all(),
            'curriculums' => Curriculum::with(['majorDegreeLevel.major', 'academicYear', 'semester'])->get(),
            'tuitionFees' => TuitionFee::all(),
            'filters' => $request->all(['search'])
        ]);
    }

    /**
     * Get tuition fee for a specific curriculum/major.
     */
    public function getTuitionFee(Request $request)
    {
        $curriculum = Curriculum::with('majorDegreeLevel')->findOrFail($request->curriculum_id);
        
        $fee = TuitionFee::where([
            'major_id' => $curriculum->majorDegreeLevel->major_id,
            'academic_year_id' => $curriculum->academic_year_id,
            'year_level' => $curriculum->year_level,
        ])->first();

        return response()->json([
            'success' => true,
            'fee' => $fee ? $fee->fee_amount : 0,
            'fee_details' => $fee // Return full object for details
        ]);
    }

    /**
     * Create a new enrollment and generate an invoice.
     */
    public function enroll(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'curriculum_id' => 'required|exists:curriculums,id',
            'total_fee' => 'required|numeric|min:0',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'net_payable' => 'required|numeric|min:0',
            'payment_plan' => 'required|in:full,installments',
            'initial_payment' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($validated) {
            $curriculum = Curriculum::findOrFail($validated['curriculum_id']);
            
            // Create Enrollment
            $enrollment = StudentEnrollment::create([
                'student_id' => $validated['student_id'],
                'curriculum_id' => $validated['curriculum_id'],
                'semester_id' => $curriculum->semester_id,
                'academic_year_id' => $curriculum->academic_year_id,
                'total_fee_to_pay' => $validated['total_fee'],
                'discount' => $validated['discount_amount'] ?? 0,
                'final_fee' => $validated['net_payable'],
                'remarks' => $validated['remarks'],
                'status' => 'registered',
            ]);

            // Determine initial payment amount
            $amountToPayNow = $validated['payment_plan'] === 'full' ? $validated['net_payable'] : ($validated['initial_payment'] ?? 0);

            if ($amountToPayNow > 0) {
                StudentPayment::create([
                    'student_id' => $enrollment->student_id,
                    'student_enrollment_id' => $enrollment->id,
                    'amount_due' => $enrollment->final_fee,
                    'amount_paid' => $amountToPayNow,
                    'balance' => max($enrollment->final_fee - $amountToPayNow, 0),
                    'payment_status' => ($enrollment->final_fee - $amountToPayNow) <= 0 ? 'paid' : 'partial',
                    'transaction_ref' => 'PAY-' . strtoupper(uniqid()),
                    'payment_date' => now(),
                    'remarks' => ($validated['payment_plan'] === 'full' ? 'បង់ផ្តាច់ (Full Payment)' : 'បង់រំលស់លើកដំបូង (Initial Installment)') . ' - ' . ($validated['remarks'] ?? ''),
                    'created_by' => auth()->id(),
                ]);
            }
            
            return redirect()->back()->with('success', 'ចុះឈ្មោះសិស្សបានជោគជ័យ ✅');
        });
    }

    /**
     * Record a payment against an enrollment.
     */
    public function pay(Request $request)
    {
        $validated = $request->validate([
            'student_enrollment_id' => 'required|exists:student_enrollments,id',
            'amount_paid' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string',
            'remarks' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($validated) {
            $enrollment = StudentEnrollment::findOrFail($validated['student_enrollment_id']);
            
            // Calculate current total paid
            $totalPaidBefore = StudentPayment::where('student_enrollment_id', $enrollment->id)->sum('amount_paid');
            $newTotalPaid = $totalPaidBefore + $validated['amount_paid'];
            $balance = $enrollment->final_fee - $newTotalPaid;
            
            $status = $balance <= 0 ? 'paid' : ($newTotalPaid > 0 ? 'partial' : 'unpaid');

            // Record Payment
            StudentPayment::create([
                'student_id' => $enrollment->student_id,
                'student_enrollment_id' => $enrollment->id,
                'amount_due' => $enrollment->final_fee,
                'amount_paid' => $validated['amount_paid'],
                'balance' => max($balance, 0),
                'payment_status' => $status,
                'payment_method' => $validated['payment_method'],
                'transaction_ref' => 'PAY-' . strtoupper(uniqid()),
                'payment_date' => now(),
                'remarks' => $validated['remarks'],
                'created_by' => auth()->id(),
            ]);

            return redirect()->back()->with('success', 'បានទទួលការបង់ប្រាក់បានជោគជ័យ ✅');
        });
    }
}
