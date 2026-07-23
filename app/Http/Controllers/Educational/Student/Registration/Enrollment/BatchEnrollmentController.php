<?php

namespace App\Http\Controllers\Educational\Student\Registration\Enrollment;

use App\Http\Controllers\Controller;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Student\StudentEnrollment;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class BatchEnrollmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.registrations.view', only: ['index', 'getEligibleStudents']),
            new Middleware('permission:academic.registrations.create', only: ['storeEnrollment']),
        ];
    }

    /**
     * Display the batch enrollment page.
     */
    public function index(Request $request)
    {
        $curriculums = Curriculum::withCount('enrollments')
            ->with(['majorDegreeLevel.major', 'academicYear', 'semester', 'studyShift'])
            ->latest()
            ->get();

        return Inertia::render('Educational/Curriculum/partials/BatchEnrollment', [
            'curriculums' => $curriculums,
            'initialStudentId' => $request->student_id ? (int) $request->student_id : null,
        ]);
    }

    /**
     * Get students eligible for enrollment into a specific curriculum
     */
    public function getEligibleStudents(Request $request, $curriculum_id)
    {
        $curriculum = Curriculum::findOrFail($curriculum_id);

        $search = $request->input('search');
        $perPage = $request->input('per_page', 10);

        $query = Student::with(['userInformation', 'enrollments.curriculum'])
            ->where('status', 'active')
            ->whereHas('enrollments.curriculum', function ($query) use ($curriculum) {
                $query->where('major_degree_level_id', $curriculum->major_degree_level_id)
                    ->where('academic_year_id', $curriculum->academic_year_id)
                    ->where('year_level', $curriculum->year_level);
            })
            ->whereDoesntHave('enrollments', function ($query) use ($curriculum) {
                $query->where('curriculum_id', $curriculum->id);
            });

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhereHas('userInformation', function ($uQ) use ($search) {
                        $uQ->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhereRaw("CONCAT(last_name, ' ', first_name) like ?", ["%{$search}%"])
                            ->orWhereRaw("CONCAT(first_name, ' ', last_name) like ?", ["%{$search}%"]);
                    });
            });
        }

        $students = $query->paginate($perPage);

        $studentsData = collect($students->items())->map(function ($student) {
            $info = $student->userInformation;

            return [
                'student_id' => $student->id,
                'code' => $student->code,
                'name' => $info->full_name ?? ($info->first_name.' '.$info->last_name),
                'first_name' => $info->first_name,
                'last_name' => $info->last_name,
                'gender' => $info->gender,
                'dob' => $info->dob ? \Carbon\Carbon::parse($info->dob)->format('d/m/Y') : null,
                'avatar' => $info->avatar ?? null,
                'registration_id' => $student->enrollments->first()?->id ?? null,
                'status' => 'active',
                'balance' => 0.0,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $studentsData,
            'pagination' => [
                'total' => $students->total(),
                'current_page' => $students->currentPage(),
                'per_page' => $students->perPage(),
                'last_page' => $students->lastPage(),
            ],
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
                if ($curriculum->max_students && ($curriculum->enrollments_count + $enrolledCount) >= $curriculum->max_students) {
                    return response()->json([
                        'success' => false,
                        'message' => "ថ្នាក់ពេញហើយ! (Class is at capacity. Enrolled {$enrolledCount} so far.)",
                    ], 422);
                }

                $exists = StudentEnrollment::where('curriculum_id', $curriculum->id)
                    ->where('student_id', $studentId)
                    ->exists();

                if (! $exists) {
                    StudentEnrollment::create([
                        'student_id' => $studentId,
                        'curriculum_id' => $curriculum->id,
                        'academic_year_id' => $curriculum->academic_year_id,
                        'semester_id' => $curriculum->semester_id,
                        'status' => 'active',
                    ]);
                    $enrolledCount++;
                } else {
                    $skippedCount++;
                }
            }

            return response()->json([
                'success' => true,
                'message' => "ការបញ្ចូលថ្នាក់ជោគជ័យ សិស្សចំនួន $enrolledCount នាក់។ (រំលងចំនួន $skippedCount នាក់)",
            ]);
        });
    }
}
