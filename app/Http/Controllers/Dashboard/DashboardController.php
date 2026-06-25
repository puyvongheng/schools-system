<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\User;
use App\Traits\HasAcademicPeriodFilters;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller implements HasMiddleware
{
    use HasAcademicPeriodFilters;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:system.dashboard.view'),
        ];
    }

    public function index(Request $request)
    {
        $request = $this->setDefaultAcademicPeriodFilters($request);
        $year = (int) $request->input('year', now()->year); // បំប្លែងជា int ដើម្បីសុវត្ថិភាព
        $cacheKey = "dashboard_index_{$year}";

        $total_user = User::count();
        // ដំណោះស្រាយ៖ ថែម $total_user ចូលទៅក្នុង use ($year, $total_user) ត្រង់នេះ
        $getDashboardData = fn () => Cache::remember($cacheKey, 60, function () use ($year, $total_user) {
            $startOfYear = Carbon::create($year)->startOfYear();
            $endOfYear = Carbon::create($year)->endOfYear();
            $counts = DB::query()
                ->selectRaw('(SELECT COUNT(*) FROM students) as totalStudents')
                ->selectRaw('(SELECT COUNT(*) FROM teachers) as totalTeacher')
                ->selectRaw('(SELECT COUNT(*) FROM major_degree_levels) as totalMajors')
                ->first();
            $totalDebt = 0;

            return [
                'total' => [
                    'totalStudents' => $counts->totalStudents,
                    'totalTeacher' => $counts->totalTeacher,
                    'totalMajors' => $counts->totalMajors,
                    'totalUser' => $total_user, // ស្គាល់យ៉ាងត្រឹមត្រូវហើយបង
                ],

            ];
        });

        // --- ទាញទិន្នន័យសិស្សសរុប និងសិស្សថ្មីតាមកម្រិតឆ្នាំ ---
        $dbData = DB::table('student_enrollments')
            ->join('curriculums', 'student_enrollments.curriculum_id', '=', 'curriculums.id')
            ->select(
                'curriculums.year_level',
                DB::raw('COUNT(DISTINCT student_enrollments.student_id) as total_student'),
                DB::raw('
                    COUNT(
                        DISTINCT CASE
                            WHEN YEAR(student_enrollments.created_at) = ?
                            THEN student_enrollments.student_id
                        END
                    ) as joined_student
                ')
            )
            ->addBinding($year, 'select') // ប្រើ safe binding ការពារ SQL Injection
            ->where('curriculums.academic_year_id', $request->academic_year_id)
            ->where('curriculums.semester_id', $request->semester_id)
            ->groupBy('curriculums.year_level')
            ->get()
            ->keyBy('year_level');

        // --- ទាញទិន្នន័យសិស្សដែលជាប់ ឬទទួលបានពិន្ទុគ្រប់ ---
        $passedStudentsData = DB::table('student_enrollments')
            ->join('curriculums', 'student_enrollments.curriculum_id', '=', 'curriculums.id')
            ->join('scores', 'student_enrollments.id', '=', 'scores.student_enrollment_id')
            ->join('score_types', 'scores.score_type_id', '=', 'score_types.id')
            ->where('curriculums.academic_year_id', $request->academic_year_id)
            ->where('curriculums.semester_id', $request->semester_id)
            ->select(
                'curriculums.year_level',
                DB::raw('COUNT(DISTINCT student_enrollments.student_id) as passed_student_count')
            )
            ->whereIn('student_enrollments.student_id', function ($query) {
                $query->select('se.student_id')
                    ->from('student_enrollments as se')
                    ->join('scores as s', 'se.id', '=', 's.student_enrollment_id')
                    ->join('score_types as st', 's.score_type_id', '=', 'st.id')
                    ->groupBy('se.student_id')
                    ->havingRaw('MIN(s.score - st.min_score) >= 0');
            })
            ->groupBy('curriculums.year_level')
            ->get()
            ->keyBy('year_level');

        // --- បញ្ចូលទិន្នន័យទាំងអស់ទៅជា Summary Array តែមួយ (លុបកូដដែលជាន់គ្នាចេញ) ---
        $years = [1, 2, 3, 4];
        $yearSummary = collect($years)->map(function ($yearLevel) use ($dbData, $passedStudentsData) {
            $data = $dbData->get($yearLevel);
            $passedData = $passedStudentsData->get($yearLevel);

            return [
                'year' => $yearLevel,
                'total_student' => $data ? (int) $data->total_student : 0,
                'joined_student' => $data ? (int) $data->joined_student : 0,
                'passed_student' => $passedData ? (int) $passedData->passed_student_count : 0,
            ];
        })->values()->toArray();

        $academicYears = AcademicYear::getCachedList();
        $semesters = $request->academic_year_id ? Semester::getCachedList($request->academic_year_id) : [];

        return Inertia::render('Dashboard/Index', [
            'filters' => [
                'academic_year_id' => $request->academic_year_id ? (int) $request->academic_year_id : null,
                'semester_id' => $request->semester_id ? (int) $request->semester_id : null,
            ],
            // ហៅ execute លើ variable function ឱ្យបានត្រឹមត្រូវ
            'total' => Inertia::defer(fn () => $getDashboardData()['total']),
            'yearSummary' => Inertia::defer(fn () => $yearSummary),
            'academicYears' => $academicYears,
            'semesters' => $semesters,
        ]);
    }
}
