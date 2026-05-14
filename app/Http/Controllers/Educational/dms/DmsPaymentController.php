<?php

namespace App\Http\Controllers\Educational\dms;

use App\Http\Controllers\Controller;
use App\Models\Educational\dms\StudentRoomAssignment;
use App\Models\Educational\Student\StudentPayment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class DmsPaymentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.dms.view', only: ['index']),
            new Middleware('permission:academic.dms.create', only: ['store']),
        ];
    }
    public function index(Request $request)
    {
        $filter = $request->query('filter', 'all');
        $academicYears = \App\Models\Educational\Calendar\AcademicYear::orderBy('generations', 'desc')->get();
        $selectedAyId = $request->query('academic_year_id', \App\Models\Educational\Calendar\AcademicYear::currentYear()?->id);
        $paymentMethods = \App\Models\Payment\PaymentMethod::where('status', true)->get();

        $assignments = StudentRoomAssignment::with(['student.userInformation', 'bed.room.dormitory', 'payments', 'academicYear'])
            ->when($selectedAyId, function($q) use ($selectedAyId) {
                $q->where('academic_year_id', $selectedAyId);
            })
            ->latest()
            ->get()
            ->map(function($a) {
                $a->total_paid = $a->payments->sum('amount_paid');
                $a->balance = $a->admin_fee - $a->total_paid;
                $a->status_calc = $a->total_paid >= $a->admin_fee ? 'paid' : ($a->total_paid > 0 ? 'partial' : 'pending');
                return $a;
            });

        if ($filter === 'pending') {
            $assignments = $assignments->where('status_calc', '!=', 'paid');
        }

        return Inertia::render('Educational/Dms/Payments', [
            'assignments' => $assignments->values(),
            'paymentMethods' => $paymentMethods,
            'academicYears' => $academicYears,
            'selectedAyId' => (int) $selectedAyId,
            'filter' => $filter
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'assignment_id' => 'required|exists:dms_student_room_assignments,id',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'amount_paid' => 'required|numeric|min:0',
            'remarks' => 'nullable|string',
        ]);

        $assignment = StudentRoomAssignment::findOrFail($request->assignment_id);

        DB::transaction(function () use ($request, $assignment) {
            StudentPayment::create([
                'student_id' => $assignment->student_id,
                'dms_student_room_assignment_id' => $assignment->id,
                'amount_due' => $assignment->admin_fee,
                'amount_paid' => $request->amount_paid,
                'balance' => $assignment->admin_fee - $request->amount_paid,
                'payment_status' => ($request->amount_paid >= $assignment->admin_fee) ? 'paid' : 'partial',
                'payment_method_id' => $request->payment_method_id,
                'payment_date' => now(),
                'created_by' => auth()->id(),
                'verify_status' => 'verified', // Admin created payments are auto-verified
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'description' => "Dormitory Administration Fee - " . ($assignment->academicYear?->name ?? ''),
                'remarks' => $request->remarks,
            ]);
        });

        return back()->with('success', 'Payment recorded successfully.');
    }
}
