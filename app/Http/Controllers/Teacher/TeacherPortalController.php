<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Educational\Curriculum\CurriculumSubject;
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Attendance\TeacherAttendance;
use App\Models\Educational\Student\StudentAttendance;
use App\Models\Educational\Score\Score;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class TeacherPortalController extends Controller
{
    private function getTeacher()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->teacher) {
            abort(403, 'Unauthorized. Teacher account required.');
        }
        return $user->teacher;
    }

    public function index()
    {
        $teacher = $this->getTeacher();
        
        $classes = CurriculumSubject::where('teacher_id', $teacher->id)
            ->with(['curriculum.academicYear', 'curriculum.semester', 'curriculum.majorDegreeLevel.major', 'subject'])
            ->get();

        return Inertia::render('teachers/Dashboard', [
            'teacher' => $teacher->load('userInformation'),
            'classes' => $classes,
        ]);
    }

    public function students(Request $request)
    {
        $teacher = $this->getTeacher();
        
        // Get all curriculum IDs where this teacher teaches
        $curriculumIds = CurriculumSubject::where('teacher_id', $teacher->id)
            ->pluck('curriculum_id')
            ->unique();

        $targetCurriculumId = $request->curriculum_id ?: $curriculumIds->first();

        $students = Student::whereHas('enrollments', function ($q) use ($targetCurriculumId) {
                $q->where('curriculum_id', $targetCurriculumId);
            })
            ->with(['userInformation', 'enrollments' => function($q) use ($targetCurriculumId) {
                $q->where('curriculum_id', $targetCurriculumId);
            }])
            ->when($request->search, function ($q, $search) {
                $q->where(fn($sub) =>
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhereHas('userInformation', fn($uq) =>
                            $uq->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                        )
                );
            })
            ->orderBy('code')
            ->paginate(15);

        $classes = CurriculumSubject::where('teacher_id', $teacher->id)
            ->with(['curriculum.academicYear', 'curriculum.semester', 'curriculum.majorDegreeLevel.major', 'subject'])
            ->get();

        return Inertia::render('teachers/StudentList', [
            'students' => $students,
            'classes' => $classes,
            'filters' => $request->all(['curriculum_id', 'search'])
        ]);
    }

    public function scores(Request $request)
    {
        $teacher = $this->getTeacher();
        
        $curriculumSubjects = CurriculumSubject::where('teacher_id', $teacher->id)
            ->with(['curriculum', 'subject'])
            ->get();

        $targetCurriculumSubjectId = $request->curriculum_subject_id ?: $curriculumSubjects->first()?->id;
        $activeCS = CurriculumSubject::with(['curriculum', 'subject'])->find($targetCurriculumSubjectId);

        $scores = [];
        if ($activeCS) {
            $scores = Score::with(['studentEnrollment.student.userInformation', 'period', 'scoreType'])
                ->where('subject_id', $activeCS->subject_id)
                ->whereHas('studentEnrollment', function($q) use ($activeCS) {
                    $q->where('curriculum_id', $activeCS->curriculum_id);
                })
                ->get();
        }

        return Inertia::render('teachers/StudentScore', [
            'scores' => $scores,
            'classes' => $curriculumSubjects,
            'activeClass' => $activeCS,
            'filters' => $request->all(['curriculum_subject_id'])
        ]);
    }

    public function attendance(Request $request)
    {
        $teacher = $this->getTeacher();
        
        $curriculumSubjects = CurriculumSubject::where('teacher_id', $teacher->id)
            ->with(['curriculum', 'subject'])
            ->get();

        $targetCurriculumSubjectId = $request->curriculum_subject_id ?: $curriculumSubjects->first()?->id;
        $activeCS = CurriculumSubject::with(['curriculum', 'subject'])->find($targetCurriculumSubjectId);

        $monthStr = $request->input('month', now()->format('Y-m'));
        $year = substr($monthStr, 0, 4);
        $monthNum = substr($monthStr, 5, 2);

        $attendances = [];
        if ($activeCS) {
            $attendances = StudentAttendance::where('subject_id', $activeCS->subject_id)
                ->whereHas('enrollment', function($q) use ($activeCS) {
                    $q->where('curriculum_id', $activeCS->curriculum_id);
                })
                ->whereYear('attendance_date', $year)
                ->whereMonth('attendance_date', $monthNum)
                ->with(['student.userInformation'])
                ->get();
        }

        return Inertia::render('teachers/StudentAttendance', [
            'attendances' => $attendances,
            'classes' => $curriculumSubjects,
            'activeClass' => $activeCS,
            'filters' => $request->all(['curriculum_subject_id', 'month'])
        ]);
    }
}
