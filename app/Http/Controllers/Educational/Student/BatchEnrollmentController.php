<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Student\StudentRegistration;
use App\Models\Educational\Student\StudentEnrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BatchEnrollmentController extends Controller
{
    /**
     * Get students eligible for enrollment into a specific curriculum
     * They must have a corresponding Registration and active payment status
     * and NOT already be enrolled in THIS curriculum.
     */
    public function getEligibleStudents($curriculum_id)
    {
        $curriculum = Curriculum::findOrFail($curriculum_id);

        $eligibleRegistrations = StudentRegistration::with('student.userInformation')
            ->where('major_id', $curriculum->majorDegreeLevel->major_id ?? null) 
            ->where('academic_year_id', $curriculum->academic_year_id)
            ->where('year_level', $curriculum->year_level) // Only show students registered for this year level
            ->whereIn('status', ['active', 'completed', 'paid', 'partially_paid'])
            ->whereDoesntHave('student.enrollments', function ($query) use ($curriculum) {
                // Check if already enrolled in ANY curriculum for the same year and semester
                $query->where('academic_year_id', $curriculum->academic_year_id)
                      ->where('semester_id', $curriculum->semester_id);
            })
            ->get();

        // Map to just the student objects combined with registration info for UI
        $students = $eligibleRegistrations->map(function ($reg) {
            $info = $reg->student->userInformation;
            return [
                'student_id'      => $reg->student->id,
                'code'            => $reg->student->code,
                'name'            => $info->full_name ?? ($info->first_name . ' ' . $info->last_name),
                'first_name'      => $info->first_name,
                'last_name'       => $info->last_name,
                'gender'          => $info->gender,
                'dob'             => $info->dob ? \Carbon\Carbon::parse($info->dob)->format('d/m/Y') : null,
                'avatar'          => $info->avatar ?? null,
                'registration_id' => $reg->id,
                'status'          => $reg->status,
                'balance'         => $reg->balance
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $students
        ]);
    }

    /**
     * Store the batch enrollment mapping records
     */
    public function storeEnrollment(Request $request)
    {
        $request->validate([
            'curriculum_id' => 'required|exists:curriculums,id',
            'student_ids' => 'required|array',
            'student_ids.*' => 'exists:students,id',
        ]);

        $curriculum = Curriculum::withCount('enrollments')->findOrFail($request->curriculum_id);
        
        return DB::transaction(function () use ($request, $curriculum) {
            $enrolledCount = 0;
            $skippedCount = 0;

            foreach ($request->student_ids as $studentId) {
                // Capacity validation per student
                if ($curriculum->max_students && ($curriculum->enrollments_count + $enrolledCount) >= $curriculum->max_students) {
                    return response()->json([
                        'success' => false,
                        'message' => "ថ្នាក់ពេញហើយ! (Class is at capacity. Enrolled {$enrolledCount} so far.)"
                    ], 422);
                }

                // Verify registration eligibility implicitly again 
                $activeReg = StudentRegistration::where('student_id', $studentId)
                    ->where('academic_year_id', $curriculum->academic_year_id)
                    ->where('year_level', $curriculum->year_level)
                    ->first();

                // Prevent duplicate enrollment mapping
                $exists = StudentEnrollment::where('curriculum_id', $curriculum->id)
                    ->where('student_id', $studentId)
                    ->exists();

                if (!$exists && $activeReg) {
                    StudentEnrollment::create([
                        'student_id'              => $studentId,
                        'curriculum_id'           => $curriculum->id,
                        'student_registration_id' => $activeReg->id,
                        'academic_year_id'        => $curriculum->academic_year_id,
                        'semester_id'             => $curriculum->semester_id,
                        'status'                  => 'active',
                    ]);
                    $enrolledCount++;
                } else {
                    $skippedCount++;
                }
            }

            return response()->json([
                'success' => true,
                'message' => "ការបញ្ចូលថ្នាក់ជោគជ័យ សិស្សចំនួន $enrolledCount នាក់។ (រំលងចំនួន $skippedCount នាក់)"
            ]);
        });
    }
}
