<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Student\StudentPayment;
use App\Traits\HasAcademicPeriodFilters;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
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

            $paymentStats = StudentPayment::query()
                ->selectRaw("
                    SUM(CASE WHEN verify_status = 'verified' THEN amount_paid ELSE 0 END) as verified_amount,
                    COUNT(CASE WHEN verify_status = 'pending' THEN 1 END) as pending_count
                ")
                ->whereYear('payment_date', $year)
                ->first();

            $totalDebt = 0;

            // 2. Monthly Data for Multi-Bar/Area Charts
            $months = collect(range(1, 12))->map(fn ($m) => Carbon::create($year, $m, 1)->format('M'));

            $monthlyExpected = \App\Models\Educational\Student\StudentRegistration::selectRaw('MONTH(created_at) as month, SUM(final_fee) as total')
                ->whereYear('created_at', $year)
                ->groupBy('month')
                ->pluck('total', 'month')
                ->toArray();

            $chartMonthly = [
                'labels' => $months,
                'expected' => array_values(array_replace(array_fill(1, 12, 0), $monthlyExpected)),
            ];

            // 3. Major Distribution (Donut Chart)
            $majorStats = MajorDegreeLevel::with('major')
                ->select('major_degree_levels.major_id', DB::raw('count(DISTINCT student_enrollments.student_id) as student_count'))
                ->join('curriculums', 'major_degree_levels.id', '=', 'curriculums.major_degree_level_id')
                ->join('student_enrollments', 'curriculums.id', '=', 'student_enrollments.curriculum_id')
                ->groupBy('major_degree_levels.major_id')
                ->get()
                ->map(fn ($m) => [
                    'name' => $m->major->name ?? 'Unknown',
                    'count' => $m->student_count,
                ]);

            // 5. Tuition Fee Registrations
            $tuitionFeeStats = \App\Models\Educational\Student\StudentRegistration::with([
                'academicYear',
                'majorDegreeLevel.major',
                'majorDegreeLevel.degreeLevel',
            ])
                ->select('academic_year_id', 'major_degree_level_id', 'year_level', DB::raw('count(DISTINCT student_id) as student_count'))
                ->whereYear('created_at', $year)
                ->groupBy('academic_year_id', 'major_degree_level_id', 'year_level')
                ->get()
                ->map(function ($reg) {
                    $academicYear = $reg->academicYear->name ?? '?';
                    $majorName = $reg->majorDegreeLevel->major->name ?? '?';
                    $degreeName = $reg->majorDegreeLevel->degreeLevel->name ?? '?';

                    return [
                        'name' => "{$academicYear} | {$majorName} ($degreeName) - Y{$reg->year_level}",
                        'count' => $reg->student_count,
                    ];
                })
                ->sortByDesc('count')
                ->values();

            return [
                'total' => [
                    'totalStudents' => $counts->totalStudents,
                    'totalTeacher'  => $counts->totalTeacher,
                    'totalMajors'   => $counts->totalMajors,
                    'totalUser'     => $total_user, // ស្គាល់យ៉ាងត្រឹមត្រូវហើយបង
                ],
                'charts' => [
                    'monthly'     => $chartMonthly,
                    'majors'      => $majorStats,
                    'tuitionFees' => $tuitionFeeStats,
                ],
            ];
        });

        // --- ទាញទិន្នន័យសិស្សសរុប និងសិស្សថ្មីតាមកម្រិតឆ្នាំ ---
        $dbData = DB::table('student_enrollments')
            ->join('curriculums', 'student_enrollments.curriculum_id', '=', 'curriculums.id')
            ->select(
                'curriculums.year_level',
                DB::raw('COUNT(DISTINCT student_enrollments.student_id) as total_student'),
                DB::raw("
                    COUNT(
                        DISTINCT CASE
                            WHEN YEAR(student_enrollments.created_at) = ?
                            THEN student_enrollments.student_id
                        END
                    ) as joined_student
                ")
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
                'year'           => $yearLevel,
                'total_student'  => $data ? (int) $data->total_student : 0,
                'joined_student' => $data ? (int) $data->joined_student : 0,
                'passed_student' => $passedData ? (int) $passedData->passed_student_count : 0,
            ];
        })->values()->toArray();

        $academicYears = AcademicYear::getCachedList();
        $semesters = $request->academic_year_id ? Semester::getCachedList($request->academic_year_id) : [];

        return Inertia::render('Dashboard/Index', [
            'filters' => [
                'academic_year_id' => $request->academic_year_id ? (int) $request->academic_year_id : null,
                'semester_id'      => $request->semester_id ? (int) $request->semester_id : null,
            ],
            // ហៅ execute លើ variable function ឱ្យបានត្រឹមត្រូវ
            'total'         => Inertia::defer(fn () => $getDashboardData()['total']),
            'charts'        => Inertia::defer(fn () => $getDashboardData()['charts']),
            'yearSummary'   => Inertia::defer(fn () => $yearSummary),
            'academicYears' => $academicYears,
            'semesters'     => $semesters,
        ]);
    }



    public function pdf(Request $request)
    {
        $year = $request->input('year', now()->year);

        // Fetch same data as index
        $data = $this->getDashboardData($year);

        // Charts might be sent as base64 images from frontend
        $charts = $request->input('chartImages', []);

        $html = view('Dashboard.pdf', array_merge($data, [
            'year' => $year,
            'chartImages' => $charts,
            'exportedBy' => auth()->user()->email ?? 'Admin',
            'date' => now()->format('d/m/Y H:i'),
        ]))->render();

        $mpdf = \App\Services\PdfService::createMpdf([
            'format' => 'A4-P', // Portrait for dashboard report usually better
            'margin_top' => 10,
            'margin_bottom' => 10,
            'margin_left' => 10,
            'margin_right' => 10,
        ]);

        $mpdf->SetTitle('របាយការណ៍សង្ខេប Dashboard');
        $mpdf->WriteHTML($html);

        return $mpdf->Output("Dashboard_Summary_{$year}.pdf", 'I');
    }

    private function getDashboardData($year)
    {
        $startOfYear = Carbon::create($year)->startOfYear();
        $endOfYear = Carbon::create($year)->endOfYear();

        $counts = DB::query()
            ->selectRaw('(SELECT COUNT(*) FROM students) as totalStudents')
            ->selectRaw('(SELECT COUNT(*) FROM teachers) as totalTeacher')
            ->selectRaw('(SELECT COUNT(*) FROM major_degree_levels) as totalMajors')
            ->selectRaw('(SELECT COUNT(*) FROM timetables_rooms) as totalRooms')
            ->first();

        $paymentStats = StudentPayment::query()
            ->selectRaw("
                SUM(CASE WHEN verify_status = 'verified' THEN amount_paid ELSE 0 END) as verified_amount,
                COUNT(CASE WHEN verify_status = 'pending' THEN 1 END) as pending_count
            ")
            ->whereYear('payment_date', $year)
            ->first();

        // Overall True Debt calculation removed for performance
        $totalDebt = 0;

        // 2. Monthly Data
        $months = collect(range(1, 12))->map(fn ($m) => Carbon::create($year, $m, 1)->format('M'));

        $monthlyRevenue = StudentPayment::selectRaw('MONTH(payment_date) as month, SUM(amount_paid) as total')
            ->where('verify_status', 'verified')
            ->whereYear('payment_date', $year)
            ->groupBy('month')
            ->pluck('total', 'month')
            ->toArray();

        $chartMonthly = [
            'labels' => $months,
            'revenue' => array_values(array_replace(array_fill(1, 12, 0), $monthlyRevenue)),
        ];

        // 3. Major Distribution
        $majorStats = MajorDegreeLevel::with('major')
            ->select('major_degree_levels.major_id', DB::raw('count(DISTINCT student_enrollments.student_id) as student_count'))
            ->join('curriculums', 'major_degree_levels.id', '=', 'curriculums.major_degree_level_id')
            ->join('student_enrollments', 'curriculums.id', '=', 'student_enrollments.curriculum_id')
            ->groupBy('major_degree_levels.major_id')
            ->get()
            ->map(fn ($m) => [
                'name' => $m->major->name ?? 'Unknown',
                'count' => $m->student_count,
            ]);

        return [
            'total' => [
                'totalStudents' => $counts->totalStudents,
                'totalTeacher' => $counts->totalTeacher,
                'totalMajors' => $counts->totalMajors,
                'totalRooms' => $counts->totalRooms,
                'totalRevenue' => $paymentStats->verified_amount ?? 0,
                'pendingPayments' => $paymentStats->pending_count ?? 0,
                'totalDebt' => (float) $totalDebt,
            ],
            'charts' => [
                'monthly' => $chartMonthly,
                'majors' => $majorStats,
            ],
        ];
    }

    public function tuitionFeeDistribution(Request $request)
    {
        $year = $request->input('year', now()->year);
        $hasYearFilter = $request->filled('year');
        $cacheKey = "dashboard_tuition_fee_distribution_{$year}_".($hasYearFilter ? '1' : '0');

        $tuitionFeeStats = Cache::remember($cacheKey, 60, function () use ($year, $hasYearFilter) {
            return \App\Models\Educational\Student\StudentRegistration::with([
                'academicYear',
                'majorDegreeLevel.major',
                'majorDegreeLevel.degreeLevel',
            ])
                ->select('academic_year_id', 'major_degree_level_id', 'year_level', DB::raw('count(DISTINCT student_id) as student_count'), DB::raw('sum(final_fee) as total_expected_revenue'))
                ->when($hasYearFilter, function ($q) use ($year) {
                    $q->whereYear('created_at', $year);
                })
                ->groupBy('academic_year_id', 'major_degree_level_id', 'year_level')
                ->get()
                ->map(function ($reg) {
                    $academicYear = $reg->academicYear->name ?? '?';
                    $majorName = $reg->majorDegreeLevel->major->name ?? '?';
                    $degreeName = $reg->majorDegreeLevel->degreeLevel->name ?? '?';

                    return [
                        'name' => "{$academicYear} | {$majorName} ($degreeName) - Y{$reg->year_level}",
                        'count' => $reg->student_count,
                        'revenue' => (float) $reg->total_expected_revenue,
                    ];
                })
                ->sortByDesc('count')
                ->values();
        });

        return Inertia::render('Dashboard/TuitionFeeDistribution', [
            'stats' => $tuitionFeeStats,
            'filters' => [
                'year' => (int) $year,
            ],
        ]);
    }

    public function curriculumDistribution(Request $request)
    {
        $year = $request->input('year', now()->year);
        $semesterId = $request->input('semester_id');
        $shiftId = $request->input('shift_id');
        $majorId = $request->input('major_id');

        $cacheKey = "dashboard_curriculum_distribution_{$year}_{$semesterId}_{$shiftId}_{$majorId}";

        $data = Cache::remember($cacheKey, 60, function () use ($year, $semesterId, $shiftId, $majorId) {
            $query = \App\Models\Educational\Curriculum\Curriculum::with([
                'majorDegreeLevel.major',
                'majorDegreeLevel.degreeLevel',
                'academicYear',
                'generation',
                'studyShift',
                'semester',
            ])
                ->withCount([
                    'enrollments as student_count' => function ($q) {
                        // If we only want to count enrollments created in that year,
                        // but usually a curriculum belongs to an academic year, so we count all matches.
                    },
                ])
                ->where(function ($q) use ($year) {
                    $q->whereYear('created_at', $year)->orWhere('academic_year_id', $year);
                });

            if ($semesterId) {
                $query->where('semester_id', $semesterId);
            }
            if ($shiftId) {
                $query->where('shift_id', $shiftId);
            }
            if ($majorId) {
                $query->whereHas('majorDegreeLevel', function ($m) use ($majorId) {
                    $m->where('major_id', $majorId);
                });
            }

            $curriculumStats = $query->get()
                ->map(function ($cur) {
                    $academicYear = $cur->academicYear->name ?? '?';
                    $majorName = $cur->majorDegreeLevel->major->name ?? '?';
                    $degreeName = $cur->majorDegreeLevel->degreeLevel->name ?? '?';
                    $shift = $cur->studyShift->name ?? '?';
                    $semesterName = $cur->semester->name ?? "S{$cur->semester_id}";
                    $generation = $cur->generation->name ?? '?';
                    $group = $cur->group ? " - ក្រុម {$cur->group}" : '';

                    return [
                        'id' => $cur->id,
                        'name' => "{$majorName} ({$degreeName}) - {$semesterName}",
                        'details' => "ជំនាន់ {$generation} | វេន {$shift}{$group} | ឆ្នាំ {$academicYear}",
                        'count' => (int) $cur->student_count,
                        'semester_id' => $cur->semester_id,
                        'shift_id' => $cur->shift_id,
                        'max_students' => $cur->max_students,
                    ];
                })
                ->sortByDesc('count')
                ->values();

            // Filter options
            $filterOptions = [
                'academicYears' => \App\Models\Educational\Calendar\AcademicYear::select('id', 'name')->get(),
                'semesters' => \App\Models\Educational\Calendar\Semester::select('id', 'name')->get(),
                'shifts' => \App\Models\Educational\Timetable\StudyShift::select('id', 'name')->get(),
                'majors' => \App\Models\Educational\Structure\Major::select('id', 'name')->get(),
            ];

            return [
                'stats' => $curriculumStats,
                'options' => $filterOptions,
            ];
        });

        return Inertia::render('Dashboard/CurriculumDistribution', [
            'stats' => $data['stats'],
            'filters' => [
                'year' => (int) $year,
                'semester_id' => $semesterId ? (int) $semesterId : null,
                'shift_id' => $shiftId ? (int) $shiftId : null,
                'major_id' => $majorId ? (int) $majorId : null,
            ],
            'options' => $data['options'],
        ]);
    }

    public function curriculumTimetableDistribution(Request $request)
    {
        $year = $request->input('year', now()->year);
        $semesterId = $request->input('semester_id');
        $shiftId = $request->input('shift_id');

        $cacheKey = "dashboard_curriculum_timetable_{$year}_{$semesterId}_{$shiftId}";

        $data = Cache::remember($cacheKey, 60, function () use ($year, $semesterId, $shiftId) {
            $query = \App\Models\Educational\Curriculum\Curriculum::with([
                'majorDegreeLevel.major',
                'majorDegreeLevel.degreeLevel',
                'academicYear',
                'generation',
                'studyShift',
                'semester',
            ])
                ->where(function ($q) use ($year) {
                    $q->whereYear('created_at', $year)->orWhere('academic_year_id', $year);
                });

            if ($semesterId) {
                $query->where('semester_id', $semesterId);
            }
            if ($shiftId) {
                $query->where('shift_id', $shiftId);
            }

            $curriculums = $query->get();

            $stats = $curriculums->map(function ($cur) {
                $hasTimetable = \App\Models\Educational\Timetable\Timetable::where([
                    'major_degree_level_id' => $cur->major_degree_level_id,
                    'academic_year_id' => $cur->academic_year_id,
                    'semester_id' => $cur->semester_id,
                    'year_level' => $cur->year_level,
                    'shift_id' => $cur->shift_id,
                    'batch' => $cur->group,
                ])->exists();

                $academicYear = $cur->academicYear->name ?? '?';
                $majorName = $cur->majorDegreeLevel->major->name ?? '?';
                $degreeName = $cur->majorDegreeLevel->degreeLevel->name ?? '?';
                $shift = $cur->studyShift->name ?? '?';
                $semesterName = $cur->semester->name ?? "S{$cur->semester_id}";
                $generation = $cur->generation->name ?? '?';
                $group = $cur->group ? " - ក្រុម {$cur->group}" : '';

                return [
                    'id' => $cur->id,
                    'name' => "{$majorName} ({$degreeName}) - {$semesterName}",
                    'details' => "ជំនាន់ {$generation} | វេន {$shift}{$group} | ឆ្នាំ {$academicYear}",
                    'has_timetable' => $hasTimetable,
                ];
            });

            $filterOptions = [
                'academicYears' => \App\Models\Educational\Calendar\AcademicYear::select('id', 'name')->get(),
                'semesters' => \App\Models\Educational\Calendar\Semester::select('id', 'name')->get(),
                'shifts' => \App\Models\Educational\Timetable\StudyShift::select('id', 'name')->get(),
            ];

            return [
                'stats' => $stats,
                'options' => $filterOptions,
            ];
        });

        return Inertia::render('Dashboard/CurriculumTimetableDistribution', [
            'stats' => $data['stats'],
            'filters' => [
                'year' => (int) $year,
                'semester_id' => $semesterId ? (int) $semesterId : null,
                'shift_id' => $shiftId ? (int) $shiftId : null,
            ],
            'options' => $data['options'],
        ]);
    }

    public function financialDistribution(Request $request)
    {
        $year = $request->input('year', now()->year);
        $cacheKey = "dashboard_financial_distribution_{$year}";

        $data = Cache::remember($cacheKey, 60, function () use ($year) {
            $months = collect(range(1, 12))->map(fn ($m) => Carbon::create($year, $m, 1)->format('M'));

            // Monthly Expected Revenue (Fees created)
            $expected = \App\Models\Educational\Student\StudentRegistration::selectRaw('MONTH(created_at) as month, SUM(final_fee) as total')
                ->whereYear('created_at', $year)
                ->groupBy('month')
                ->pluck('total', 'month')
                ->toArray();

            // Monthly Collected Revenue (Payments verified)
            $collected = StudentPayment::selectRaw('MONTH(payment_date) as month, SUM(amount_paid) as total')
                ->where('verify_status', 'verified')
                ->whereYear('payment_date', $year)
                ->groupBy('month')
                ->pluck('total', 'month')
                ->toArray();

            $chart = [
                'labels' => $months,
                'expected' => array_values(array_replace(array_fill(1, 12, 0), $expected)),
                'collected' => array_values(array_replace(array_fill(1, 12, 0), $collected)),
            ];

            // Also some stats for summary
            $totalExpected = array_sum($expected);
            $totalCollected = array_sum($collected);

            return [
                'chart' => $chart,
                'totals' => [
                    'expected' => (float) $totalExpected,
                    'collected' => (float) $totalCollected,
                    'debt' => (float) max(0, $totalExpected - $totalCollected),
                ],
            ];
        });

        return Inertia::render('Dashboard/FinancialDistribution', [
            'chart' => $data['chart'],
            'totals' => $data['totals'],
            'filters' => [
                'year' => (int) $year,
            ],
        ]);
    }
}
