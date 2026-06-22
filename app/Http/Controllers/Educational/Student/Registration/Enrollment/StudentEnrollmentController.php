<?php

namespace App\Http\Controllers\Educational\Student\Registration\Enrollment;

use App\Http\Controllers\Controller;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Student\StudentPayment;
use App\Models\Educational\Student\StudentRegistration;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class StudentEnrollmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.registrations.view', only: ['showEnrollment']),
            new Middleware('permission:academic.registrations.create', only: ['enrollStudent']),
            new Middleware('permission:academic.registrations.delete', only: ['removeEnrollment']),
        ];
    }

    public function showEnrollment($id)
    {
        try {
            $enrollment = StudentEnrollment::with([
                'curriculum.semester',
                'curriculum.majorDegreeLevel.major',
            ])->findOrFail($id);

            // 🔹 ទាញប្រវត្តិបង់ប្រាក់ទាំងអស់សម្រាប់វគ្គនេះ
            $payments = StudentPayment::where('student_enrollment_id', $enrollment->id)
                ->orderBy('payment_date', 'desc')
                ->get([
                    'id',
                    'amount_due',
                    'amount_paid',
                    'balance',
                    'payment_status',
                    'payment_method_id',
                    'payment_date',
                ]);

            $lastPayment = $payments->first();
            $totalPaid = $payments->sum('amount_paid');
            $totalDue = $enrollment->final_fee ?? $enrollment->curriculum->price ?? 0;
            $remainingBalance = $totalDue - $totalPaid;

            // 📅 ទាញយកថ្ងៃខែពី Semester
            $semester = $enrollment->curriculum->semester;

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $enrollment->id,
                    'student_id' => $enrollment->student_id,
                    'tuition_fee' => $totalDue,
                    'final_fee' => $totalDue,
                    'total_due' => $totalDue,
                    'total_paid' => $totalPaid,
                    'remaining_balance' => max($remainingBalance, 0),
                    'status' => $enrollment->status,

                    // 🔹 បន្ថែមថ្ងៃខែសិក្សាសម្រាប់ឱ្យដឹងថ្ងៃត្រូវបង់ (Start/End Date)
                    'semester' => $semester,

                    // 💰 ការបង់ប្រាក់ចុងក្រោយបំផុត
                    'last_payment' => $lastPayment ? [
                        'id' => $lastPayment->id,
                        'amount_due' => $lastPayment->amount_due,
                        'amount_paid' => $lastPayment->amount_paid,
                        'balance' => $lastPayment->balance,
                        'payment_status' => $lastPayment->payment_status,
                        'payment_method_id' => $lastPayment->payment_method_id,
                        'payment_date' => $lastPayment->payment_date
                            ? Carbon::parse($lastPayment->payment_date)->format('Y-m-d')
                            : null,
                    ] : null,
                    'payment_history' => $payments->map(function ($p) {
                        return [
                            'id' => $p->id,
                            'amount_due' => $p->amount_due,
                            'amount_paid' => $p->amount_paid,
                            'balance' => $p->balance,
                            'payment_status' => $p->payment_status,
                            'payment_method_id' => $p->payment_method_id,
                            'payment_date' => $p->payment_date
                                ? Carbon::parse($p->payment_date)->format('Y-m-d')
                                : null,
                        ];
                    }),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'រកមិនឃើញព័ត៌មានវគ្គសិក្សា',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    public function enrollStudent(Request $request)
    {
        $validated = $request->validate([
            'registration_id' => 'required|exists:student_registrations,id',
            'curriculum_id' => 'required|exists:curriculums,id',
        ]);

        try {
            $reg = StudentRegistration::findOrFail($validated['registration_id']);
            $cur = Curriculum::findOrFail($validated['curriculum_id']);

            // 1. Check Matching (Major, Academic Year, Year Level)
            if ($reg->major_degree_level_id != $cur->major_degree_level_id) {
                return response()->json(['success' => false, 'message' => 'ជំនាញរបស់សិស្ស និងថ្នាក់នេះមិនត្រូវគ្នាទេ ❌'], 400);
            }
            if ($reg->academic_year_id != $cur->academic_year_id) {
                return response()->json(['success' => false, 'message' => 'ឆ្នាំសិក្សារបស់សិស្ស និងថ្នាក់នេះមិនត្រូវគ្នាទេ ❌'], 400);
            }
            if ($reg->year_level && $cur->year_level && $reg->year_level != $cur->year_level) {
                return response()->json(['success' => false, 'message' => 'កម្រិតឆ្នាំសិក្សាមិនត្រូវគ្នាទេ ❌'], 400);
            }
            // 2. Check Capacity
            if ($cur->isFull()) {
                return response()->json(['success' => false, 'message' => 'ថ្នាក់នេះបានពេញហើយ មិនអាចបញ្ចូលសិស្សបន្ថែមបានទេ ❌'], 400);
            }

            // 3. Check Semester Progression (តាមរយៈ Semester Name)
            $latestEnrollment = StudentEnrollment::where('student_id', $reg->student_id)
                ->whereHas('curriculum', function ($q) use ($reg) {
                    $q->where('major_degree_level_id', $reg->major_degree_level_id)
                        ->where('academic_year_id', $reg->academic_year_id)
                        ->where('year_level', $reg->year_level);
                })
                ->join('curriculums', 'student_enrollments.curriculum_id', '=', 'curriculums.id')
                ->join('academic_semesters', 'curriculums.semester_id', '=', 'academic_semesters.id')
                ->orderBy('academic_semesters.name', 'desc')
                ->select('student_enrollments.*', 'academic_semesters.name as sem_name')
                ->first();

            if ($latestEnrollment) {
                $newSemester = $cur->semester;

                if ($newSemester) {
                    if ($newSemester->name <= $latestEnrollment->sem_name) {
                        return response()->json([
                            'success' => false,
                            'message' => "សិស្សធ្លាប់មានប្រវត្តិចុះឈ្មោះក្នុង \"{$latestEnrollment->sem_name}\" រួចហើយ។ សម្រាប់ការចុះឈ្មោះថ្មី ត្រូវតែជាឆមាសដែលខ្ពស់ជាងនេះ (ដូចជា ឆមាសបន្ទាប់ ឬ Summer)។ ❌",
                        ], 400);
                    }
                }
            }

            // Using updateOrCreate ensures we don't have duplicate enrollment records for same student/class
            $enrollment = StudentEnrollment::updateOrCreate(
                [
                    'student_id' => $reg->student_id,
                    'curriculum_id' => $cur->id,
                ],
                [
                    'student_registration_id' => $reg->id,
                    'academic_year_id' => $reg->academic_year_id,
                    'semester_id' => $cur->semester_id,
                    'status' => 'active',
                ]
            );

            return response()->json(['success' => true, 'message' => 'បានបញ្ចូលសិស្សទៅក្នុងថ្នាក់ជោគជ័យ ✅']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function updateStatus($en)
    {
        try {

        } catch (\Throwable $e) {

            return back()->with(
                'error',
                $e->getMessage()
            );

        }
    }

    public function removeEnrollment($id)
    {
        try {
            StudentEnrollment::deleteEnrollment($id);

            return back()->with(
                'success',
                'Enrollment deleted successfully'
            );
        } catch (\Throwable $e) {
            return back()->with(
                'error',
                $e->getMessage()
            );

        }
    }
}
