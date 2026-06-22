<?php

namespace App\Http\Controllers\Educational\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Curriculum\CurriculumSubject;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use Illuminate\Http\Request;
use App\Traits\HasAcademicPeriodFilters;


use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class TeacherSubjectController extends Controller implements HasMiddleware
{
    use HasAcademicPeriodFilters;
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.teachers.view', only: ['index', 'teachingClasses']),
            new Middleware('permission:academic.teachers.edit', only: ['store']),
        ];
    }
    /**
     * Get paginated subjects for assignment
     */
    public function index(Request $request, Teacher $teacher)
    {
        $query = Subject::query();
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
        }

        return response()->json([
            'teacher' => $teacher,
            'subjects' => $query->paginate(10),
            'assigned_ids' => $teacher->subjects()->pluck('subjects.id')->toArray()
        ]);
    }

    /**
     * Get classes taught by teacher
     */
    public function teachingClasses(Request $request, Teacher $teacher)
    {



        $query = CurriculumSubject::where('teacher_id', $teacher->id)
            ->with(['curriculum.academicYear', 'curriculum.semester', 'subject']);


        $request = $this->setDefaultAcademicPeriodFilters($request);


        if ($request->filled('academic_year_id')) {
            $query->whereHas('curriculum', function($q) use ($request) {
                $q->where('academic_year_id', $request->academic_year_id);
            });
        }

        if ($request->filled('semester_id')) {
            $query->whereHas('curriculum', function($q) use ($request) {
                $q->where('semester_id', $request->semester_id);
            });
        }

        $classes = $query->paginate($request->input('per_page', 10));

        return response()->json([
            'classes' => $classes,
            'filters' => [
                'academic_years' => AcademicYear::select('id', 'name')->get(),
                'semesters' => Semester::select('id', 'name')->get(),
            ]
        ]);
    }

    /**
     * Sync assigned subjects for a teacher
     */
    public function store(Request $request, Teacher $teacher)
    {

        $request->validate([
            'subject_ids' => 'nullable|array',
            'subject_ids.*' => 'exists:subjects,id',
        ]);

        $teacher->subjects()->sync($request->input('subject_ids', []));

        return response()->json([
            'success' => true,
            'message' => 'Subjects assigned successfully'
        ]);
    }
}
