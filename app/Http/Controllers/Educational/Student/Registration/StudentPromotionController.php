<?php

namespace App\Http\Controllers\Educational\Student\Registration;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Student\StudentRegistration;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Timetable\StudyShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class StudentPromotionController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.registrations.view', only: ['index', 'getProgress']),
            new Middleware('permission:academic.registrations.create', only: ['promote']),
        ];
    }
    public function index(Request $request)
    {
        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name']);
        
        $filters = $request->only(['academic_year_id', 'semester_id']);
        
        $students = [];
        if ($request->filled(['academic_year_id', 'semester_id'])) {
            $students = Student::whereHas('enrollments', function ($q) use ($request) {
                $q->where('academic_year_id', $request->academic_year_id)
                  ->where('semester_id', $request->semester_id)
                  ->where('status', 'active');
            })
            ->with(['userInformation', 'enrollments' => function($q) use ($request) {
                $q->where('academic_year_id', $request->academic_year_id)
                  ->where('semester_id', $request->semester_id)
                  ->with(['curriculum.majorDegreeLevel.major', 'curriculum.studyShift']);
            }])
            ->get()
            ->map(function($student) {
                $currentEn = $student->enrollments->first();
                $nextStep = $this->calculateNextStep($currentEn);
                $student->next_step = $nextStep;
                return $student;
            });
        }

        return Inertia::render('Educational/Student/components/Promotion', [
            'students' => $students,
            'academicYears' => $academicYears,
            'semesters' => $request->academic_year_id ? Semester::where('academic_year_id', $request->academic_year_id)->get() : [],
            'filters' => $filters
        ]);
    }

    private function calculateNextStep($currentEn)
    {
        if (!$currentEn || !$currentEn->curriculum) return null;

        $curr = $currentEn->curriculum;
        $nextSemesterId = ($curr->semester_id == 1) ? 2 : 1;
        $nextYearLevel = ($curr->semester_id == 2) ? $curr->year_level + 1 : $curr->year_level;
        
        $targetAyId = $curr->academic_year_id;
        if ($curr->semester_id == 2) {
            // Find the next academic year based on start date or ID
            $nextAy = AcademicYear::where('start_date', '>', $curr->academicYear->start_date)
                ->orderBy('start_date', 'asc')
                ->first();
            $targetAyId = $nextAy?->id;
        }

        if (!$targetAyId) return null;

        return Curriculum::where([
            'major_degree_level_id' => $curr->major_degree_level_id,
            'academic_year_id' => $targetAyId,
            'semester_id' => $nextSemesterId,
            'shift_id' => $curr->shift_id,
            'year_level' => $nextYearLevel,
            'generation_id' => $curr->generation_id,
        ])->first();
    }

    public function promote(Request $request)
    {
        $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'semester_id' => 'required|exists:academic_semesters,id',
        ]);

        \App\Jobs\Educational\Student\PromoteStudentsJob::dispatch(
            $request->academic_year_id,
            $request->semester_id
        );

        return back()->with('success', "ការរុញសិស្សឡើងថ្នាក់បានចាប់ផ្តើមអនុវត្តក្នុងប្រព័ន្ធ (Background Job Started).");
    }

    public function getProgress(Request $request)
    {
        $ayId = $request->academic_year_id;
        $sId = $request->semester_id;
        $cacheKey = "promotion_progress_{$ayId}_{$sId}";
        
        return response()->json(
            \Illuminate\Support\Facades\Cache::get($cacheKey, ['percent' => 0, 'status' => 'idle'])
        );
    }
}
