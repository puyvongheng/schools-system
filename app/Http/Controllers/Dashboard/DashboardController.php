<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\User;
use App\Traits\HasAcademicPeriodFilters;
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
        $academicYearId = $request->academic_year_id ? (int) $request->academic_year_id : null;
        $semesterId = $request->semester_id ? (int) $request->semester_id : null;
        $year = (int) $request->input('year', now()->year); // បំប្លែងជា int ដើម្បីសុវត្ថិភាព

        $cacheKey = 'dashboard_data_'.($academicYearId ?? 'all').'_'.($semesterId ?? 'all')."_{$year}";

        \App\Services\CacheHelper::registerKey('dashboard_data_keys', $cacheKey);

        $dashboardData = Cache::remember($cacheKey, 3600, function () use ($academicYearId, $semesterId, $year) {
            $total_user = User::count();
            $counts = DB::query()
                ->selectRaw('(SELECT COUNT(*) FROM students) as totalStudents')
                ->selectRaw('(SELECT COUNT(*) FROM teachers) as totalTeacher')
                ->selectRaw('(SELECT COUNT(*) FROM major_degree_levels) as totalMajorDegreeLevels')
                ->selectRaw('(SELECT COUNT(*) FROM majors) as totalMajors')
                ->selectRaw('(SELECT COUNT(*) FROM subjects) as totalSubjects')
                ->selectRaw('(SELECT COUNT(*) FROM faculties) as totalFaculties')
                ->selectRaw('(SELECT COUNT(*) FROM departments) as totalDepartments')
                ->first();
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
                ->where('curriculums.academic_year_id', $academicYearId)
                ->where('curriculums.semester_id', $semesterId)
                ->groupBy('curriculums.year_level')
                ->get()
                ->keyBy('year_level');

            // --- ទាញទិន្នន័យសិស្សដែលជាប់ ឬទទួលបានពិន្ទុគ្រប់ ---
            $passedStudentsData = DB::table('student_enrollments')
                ->join('curriculums', 'student_enrollments.curriculum_id', '=', 'curriculums.id')
                ->join('scores', 'student_enrollments.id', '=', 'scores.student_enrollment_id')
                ->join('score_types', 'scores.score_type_id', '=', 'score_types.id')
                ->where('curriculums.academic_year_id', $academicYearId)
                ->where('curriculums.semester_id', $semesterId)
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

            // --- បញ្ចូលទិន្នន័យទាំងអស់ទៅជា Summary Array តែមួយ ---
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

            return [
                'total' => [
                    'totalStudents' => $counts->totalStudents,
                    'totalTeacher' => $counts->totalTeacher,
                    'totalMajorDegreeLevels' => $counts->totalMajorDegreeLevels,
                    'totalMajors' => $counts->totalMajors,
                    'totalSubjects' => $counts->totalSubjects,
                    'totalFaculties' => $counts->totalFaculties,
                    'totalDepartments' => $counts->totalDepartments,
                    'totalUser' => $total_user,
                ],
                'yearSummary' => $yearSummary,
            ];
        });

        $academicYears = AcademicYear::getCachedList();
        $semesters = $academicYearId ? Semester::getCachedList($academicYearId) : [];

        return Inertia::render('Dashboard/Index', [
            'filters' => [
                'academic_year_id' => $academicYearId,
                'semester_id' => $semesterId,
            ],
            'total' => Inertia::defer(fn () => $dashboardData['total']),
            'yearSummary' => Inertia::defer(fn () => $dashboardData['yearSummary']),
            'academicYears' => $academicYears,
            'semesters' => $semesters,
        ]);
    }
}
