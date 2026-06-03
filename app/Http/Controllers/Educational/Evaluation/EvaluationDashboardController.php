<?php

namespace App\Http\Controllers\Educational\Evaluation;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Evaluation\Evaluation;
use App\Traits\HasAcademicPeriodFilters;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class EvaluationDashboardController extends Controller implements HasMiddleware
{
    use HasAcademicPeriodFilters;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:evaluations.evaluations.view', only: ['dashboard', 'analytics']),
        ];
    }

    public function dashboard(Request $request)
    {
        $request = $this->setDefaultAcademicPeriodFilters($request);

        $query = Evaluation::query()->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id');

        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }
        if ($request->semester_id) {
            $query->where('semester_id', $request->semester_id);
        }

        $getStats = function () use ($query) {
            $totalEvaluations = $query->count();

            $recentEvaluations = (clone $query)
                ->select('evaluations.*')
                ->with(['teacher.userInformation', 'studyShift', 'majorDegreeLevel.major'])
                ->latest('evaluations.created_at')
                ->take(6)
                ->get();

            $shiftStats = (clone $query)
                ->select('evaluation_forms.study_shift_id', DB::raw('count(*) as total'))
                ->with('studyShift')
                ->groupBy('evaluation_forms.study_shift_id')
                ->get();

            $teacherStats = (clone $query)
                ->join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
                ->select(
                    'evaluations.teacher_id',
                    DB::raw('count(DISTINCT evaluations.id) as total_evaluations'),
                    DB::raw('AVG(evaluation_scores.score) as avg_score')
                )
                ->with('teacher.userInformation')
                ->groupBy('evaluations.teacher_id')
                ->orderBy('avg_score', 'desc')
                ->take(5)
                ->get();

            $monthlyTrend = (clone $query)
                ->select(
                    DB::raw('DATE_FORMAT(evaluations.created_at, "%Y-%m") as month'),
                    DB::raw('count(*) as total')
                )
                ->groupBy('month')
                ->orderBy('month', 'asc')
                ->take(6)
                ->get();

            $departmentStats = (clone $query)
                ->join('teachers', 'evaluations.teacher_id', '=', 'teachers.id')
                ->join('departments', 'teachers.departments_id', '=', 'departments.id')
                ->select(
                    'departments.name as department_name',
                    DB::raw('count(DISTINCT teachers.id) as total_teachers')
                )
                ->groupBy('departments.id', 'departments.name')
                ->get();

            return [
                'totalEvaluations' => $totalEvaluations,
                'recentEvaluations' => $recentEvaluations,
                'shiftStats' => $shiftStats,
                'teacherStats' => $teacherStats,
                'monthlyTrend' => $monthlyTrend,
                'departmentStats' => $departmentStats,
            ];
        };

        $academicYears = AcademicYear::getCachedList();
        $semesters = $request->academic_year_id ? Semester::getCachedList($request->academic_year_id) : [];

        return Inertia::render('Educational/Evaluation/Dashboard', [
            'stats' => Inertia::defer($getStats),
            'filters' => [
                'academic_year_id' => $request->academic_year_id ? (int) $request->academic_year_id : null,
                'semester_id' => $request->semester_id ? (int) $request->semester_id : null,
            ],
            'academicYears' => $academicYears,
            'semesters' => $semesters,
        ]);
    }

    public function analytics(Request $request)
    {
        // 1. Average score per criteria
        $criteriaStats = DB::table('evaluation_scores')
            ->join('evaluation_criteria', 'evaluation_scores.criteria_id', '=', 'evaluation_criteria.id')
            ->select('evaluation_criteria.id', 'evaluation_criteria.code', 'evaluation_criteria.question', DB::raw('AVG(evaluation_scores.score) as avg_score'))
            ->groupBy('evaluation_criteria.id', 'evaluation_criteria.code', 'evaluation_criteria.question')
            ->get();

        // 2. Teacher rankings (Top 10)
        $teacherRankings = DB::table('evaluations')
            ->join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
            ->join('teachers', 'evaluations.teacher_id', '=', 'teachers.id')
            ->join('user_information', 'teachers.user_information_id', '=', 'user_information.id')
            ->select(
                'teachers.id',
                'user_information.first_name',
                'user_information.last_name',
                'user_information.latin_first_name',
                'user_information.latin_last_name',
                'user_information.avatar',
                DB::raw('AVG(evaluation_scores.score) as avg_score'),
                DB::raw('count(DISTINCT evaluations.id) as total_reviews')
            )
            ->groupBy(
                'teachers.id',
                'user_information.id',
                'user_information.first_name',
                'user_information.last_name',
                'user_information.latin_first_name',
                'user_information.latin_last_name',
                'user_information.avatar'
            )
            ->orderBy('avg_score', 'desc')
            ->take(10)
            ->get();

        // 3. Monthly Trend (Total evaluations over 12 months)
        $monthlyTrend = DB::table('evaluations')
            ->select(DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'), DB::raw('count(*) as total'))
            ->groupBy('month')
            ->orderBy('month', 'asc')
            ->take(12)
            ->get();

        // 4. Academic Year Summary
        $academicYearStats = DB::table('evaluations')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->join('academic_years', 'evaluation_forms.academic_year_id', '=', 'academic_years.id')
            ->select('academic_years.name', DB::raw('count(*) as total'))
            ->groupBy('academic_years.id', 'academic_years.name')
            ->get();

        return Inertia::render('Educational/Evaluation/Reports/Analytics', [
            'criteriaStats' => $criteriaStats,
            'teacherStats' => $teacherRankings,
            'monthlyTrend' => $monthlyTrend,
            'academicYearStats' => $academicYearStats,
        ]);
    }
}
