<?php
namespace App\Http\Controllers\Educational\Score;
use App\Http\Controllers\Controller;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Calendar\{AcademicYear, Semester};
use App\Models\Educational\Student\Student;
use App\Models\Educational\Score\Score;
use App\Models\Educational\Evaluation\Evaluation;
use App\Models\Educational\Evaluation\EvaluationForm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Mpdf\Mpdf;


use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class TranscriptController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.scores.view', only: ['index', 'indexPdf']),
        ];
    }
    /**
     * Authorize that the current user can view the requested student's transcript.
     * #comment: Allow admins/teachers with view_scores permission or the student themselves.
     */
    private function authorizeStudentView($student_id)
    {
        $user = Auth::user();
        if ($user->can('view_scores')) {
            return true;
        }

        if ($user->student && $user->student->id == $student_id) {
            return true;
        }

        abort(403, 'This action is unauthorized.');
    }

    public function index(Request $request)
    {
        // 1. Get Filters
        $filters = $request->only([
            'search',
            'gender',
            'academic_year_id',
            'major_id',
            'major_degree_level_id',
            'semester_id',
        ]);
        $user = Auth::user();
        $isAdmin = $user && $user->hasRole(['admin', 'Admin', 'Super-Admin']);
        $teacherId = $user?->teacher->id ?? null;

        $majors = $isAdmin
            ? Major::select('id', 'name')->get()
            : ($teacherId ? Major::getMyMajor($teacherId) : collect());

        $academicYears = AcademicYear::orderBy('name', 'desc')->get();

        $mdlData = $isAdmin
            ? MajorDegreeLevel::with('degreeLevel', 'major')->get()
            : ($teacherId ? MajorDegreeLevel::getMyMajorDegreeLevel($teacherId) : collect());

        $majorDegreeLevels = $mdlData->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->major->name . ' - ' . $item->degreeLevel->name
            ];
        });
        $semesters = Semester::all();

        // 3. Query Students
        $query = Student::with([
            'userInformation',
            'enrollments.curriculum.majorDegreeLevel.major',
            'enrollments.curriculum.academicYear',
        ]);

        // --- A. FILTER: User Information (Gender, Name) ---
        $query->whereHas('userInformation', function ($q) use ($filters) {
            if (!empty($filters['gender'])) {
                $q->where('gender', $filters['gender']);
            }
            if (!empty($filters['search'])) {
                $q->where(function ($sub) use ($filters) {
                    $sub->where('latin_first_name', 'like', "%{$filters['search']}%")
                        ->orWhere('latin_last_name', 'like', "%{$filters['search']}%");
                });
            }
        });

        if (!empty($filters['search'])) {
            // Also check student code alongside name
            $query->orWhere('code', 'like', "%{$filters['search']}%");
        }

        // --- B. FILTER: Enrollment Details (Year, Major, Degree) ---
        // Only apply whereHas if at least one enrollment filter is active
        $hasEnrollFilter = !empty($filters['academic_year_id'])
            || !empty($filters['major_id'])
            || !empty($filters['major_degree_level_id']);

        if ($hasEnrollFilter) {
            $query->whereHas('enrollments.curriculum', function ($q) use ($filters) {
                if (!empty($filters['academic_year_id'])) {
                    $q->where('academic_year_id', $filters['academic_year_id']);
                }
                if (!empty($filters['major_id'])) {
                    $q->whereHas('majorDegreeLevel', fn($m) => $m->where('major_id', $filters['major_id']));
                }
                if (!empty($filters['major_degree_level_id'])) {
                    $q->where('major_degree_level_id', $filters['major_degree_level_id']);
                }
            });
        }

        // --- C. FILTER: Term (Via Scores/Exams) ---
        // Since Terms are usually linked to Exams, we filter students who have taken an exam in this term.
        // if (!empty($filters['term_id'])) {
        //     $query->whereHas('scores.exam', function ($q) use ($filters) {
        //         $q->where('term_id', $filters['term_id']);
        //     });
        // }

        // Fetch Collection
        $studentsCollection = $query->get();

        // 4. Compute GPA from DB (via enrollment IDs)
        $studentIds = $studentsCollection->pluck('id');

        // Get enrollment_id -> student_id mapping
        $enrollmentMap = \App\Models\Educational\Student\StudentEnrollment::whereIn('student_id', $studentIds)
            ->get(['id', 'student_id'])
            ->groupBy('student_id');

        // Get all scores for these enrollments
        $allEnrollmentIds = $enrollmentMap->flatten()->pluck('id');
        $allScores = Score::with(['subject', 'scoreType'])
            ->whereIn('student_enrollment_id', $allEnrollmentIds)
            ->get()
            ->groupBy('student_enrollment_id');

        $rankedStudents = $studentsCollection->map(function ($student) use ($enrollmentMap, $allScores) {
            $enrollment = $student->enrollments->first();
            $majorName = $enrollment?->curriculum?->majorDegreeLevel?->major?->name ?? 'N/A';
            $yearName = $enrollment?->curriculum?->academicYear?->name ?? '-';
            $fullName = ($student->userInformation->latin_last_name ?? '') . ' ' . ($student->userInformation->latin_first_name ?? '');

            // Collect scores for all enrollments of this student
            $studentEnrollIds = $enrollmentMap->get($student->id, collect())->pluck('id');
            $myScores = $studentEnrollIds->flatMap(fn($eid) => $allScores->get($eid, collect()));

            $subjectScoresGrouped = $myScores->groupBy('subject_id');

            $totalPoints = 0;
            $totalCredits = 0;
            $scoreBreakdown = [];

            foreach ($subjectScoresGrouped as $subId => $subScores) {
                $subject = $subScores->first()->subject;
                if ($subject) {
                    $totalScore = 0;
                    foreach ($subScores as $s) {
                        $totalScore += $s->score;
                    }

                    $credits = $subject->credit_score ?? 3;
                    $gpaPoint = $this->calculateGPAPoint($totalScore);
                    $totalPoints += ($gpaPoint * $credits);
                    $totalCredits += $credits;

                    $scoreBreakdown[] = [
                        'subject' => $subject->name ?? '-',
                        'score' => round($totalScore, 2),
                    ];
                }
            }

            $gpa = $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0.00;

            return [
                'id' => $student->id,
                'code' => $student->code,
                'name' => $fullName,
                'gender' => $student->userInformation->gender ?? '-',
                'dob' => $student->userInformation->dob ?? '-',
                'avatar' => $student->userInformation->avatar ?? null,
                'major' => $majorName,
                'academic_year' => $yearName,
                'gpa' => $gpa,
                'total_credits' => $totalCredits,
                'score_breakdown' => $scoreBreakdown,
            ];
        })
            ->sortByDesc('gpa')
            ->values()
            ->map(function ($item, $index) {
                if (is_array($item)) {
                    $item['rank'] = $index + 1;
                } else {
                    $item->rank = $index + 1;
                }
                return $item;
            });

        return inertia('Educational/Score/Transcript/Index', [
            'students' => $rankedStudents,
            // Pass Dropdowns to View
            'dropdowns' => [
                'majors' => $majors,
                'academic_years' => $academicYears,
                'major_degree_levels' => $majorDegreeLevels,
                'semesters' => $semesters,
                'terms' => [],
            ],
            'filters' => $filters
        ]);
    }




    public function indexPdf(Request $request)
    {
        // 1. Safe Filter Extraction
        $filters = $request->only([
            'search',
            'gender',
            'academic_year_id',
            'major_id',
            'major_degree_level_id',
            'semester_id',
        ]);

        // 2. Query Setup
        $query = Student::with([
            'userInformation',
            'enrollments.curriculum.majorDegreeLevel.major',
            'scores.subject'
        ]);

        // --- FILTERING ---

        // A. User Info (Name/Gender)
        $query->whereHas('userInformation', function ($q) use ($filters) {
            if (!empty($filters['gender'])) {
                $q->where('gender', $filters['gender']);
            }
            if (!empty($filters['search'])) {
                $q->where(function ($sub) use ($filters) {
                    $sub->where('latin_first_name', 'like', "%{$filters['search']}%")
                        ->orWhere('latin_last_name', 'like', "%{$filters['search']}%");
                });
            }
        });

        // Search by Code (OR condition logic fixed to wrap properly)
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->whereHas('userInformation', function ($u) use ($filters) {
                    $u->where('latin_first_name', 'like', "%{$filters['search']}%")
                        ->orWhere('latin_last_name', 'like', "%{$filters['search']}%");
                })->orWhere('code', 'like', "%{$filters['search']}%");
            });
        }

        // B. Enrollment Filters (Note: Removed semester_id if column doesn't exist)
        $query->whereHas('enrollments.curriculum', function ($q) use ($filters) {
            if (!empty($filters['academic_year_id']))
                $q->where('academic_year_id', $filters['academic_year_id']);
            if (!empty($filters['major_id'])) {
                $q->whereHas('majorDegreeLevel', fn($m) => $m->where('major_id', $filters['major_id']));
            }
            if (!empty($filters['major_degree_level_id']))
                $q->where('major_degree_level_id', $filters['major_degree_level_id']);
        });

        // C. Term Filter (Via Scores/Exam)
        // if (!empty($filters['term_id'])) {
        //     $query->whereHas('scores.exam', function ($q) use ($filters) {
        //         $q->where('term_id', $filters['term_id']);
        //     });
        // }

        // 3. Get Data
        $studentsCollection = $query->get();

        // 4. Extract Subjects for Columns
        // Use values() to ensure array keys are reset to 0,1,2... to avoid "Undefined key" issues
        $allSubjectIds = $studentsCollection->pluck('scores')->flatten()->pluck('subject_id')->unique()->values();

        if ($allSubjectIds->isEmpty()) {
            $subjects = collect([]);
        } else {
            $subjects = \App\Models\Educational\Structure\Subject::whereIn('id', $allSubjectIds)->orderBy('name')->get();
        }

        // 5. Map Data for View
        $rankedStudents = $studentsCollection->map(function ($student) use ($subjects) {

            // Name Safety
            $latinName = strtoupper(($student->userInformation->latin_last_name ?? '') . ' ' . ($student->userInformation->latin_first_name ?? ''));
            $khmerName = ($student->userInformation->last_name ?? '') . ' ' . ($student->userInformation->first_name ?? '');

            // Grades Logic
            $gradeList = [];
            $totalPoints = 0;
            $totalCredits = 0;

            foreach ($subjects as $subject) {
                // Find score
                $scoreRecord = $student->scores->where('subject_id', $subject->id)->first();

                if ($scoreRecord) {
                    $val = $scoreRecord->score;
                    $grade = $this->calculateGrade($val);

                    // Store as array for the view
                    $gradeList[$subject->id] = [
                        'val' => $val,    // Numeric (e.g. 85)
                        'grade' => $grade // Letter (e.g. A)
                    ];

                    $credits = $subject->credit_score ?? 3;
                    $totalPoints += ($this->calculateGPAPoint($val) * $credits);
                    $totalCredits += $credits;
                } else {
                    $gradeList[$subject->id] = null;
                }
            }

            $gpa = $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0.00;

            return [
                'code' => $student->code,
                'name_kh' => $khmerName,
                'name_latin' => $latinName,
                'gender' => optional($student->userInformation)->gender == 'Male' ? 'ប្រុស' : 'ស្រី',
                'grades' => $gradeList,
                'gpa' => $gpa
            ];
        })
            ->sortByDesc('gpa')
            ->values() // Reset keys to 0, 1, 2...
            ->map(function ($item, $index) {
                $item['rank'] = $index + 1;
                return $item;
            });

        // 6. Generate PDF
        $yearName = 'All Years';
        if (!empty($filters['academic_year_id'])) {
            $yearName = AcademicYear::find($filters['academic_year_id'])?->name ?? 'Unknown';
        }

        $html = view('Educational.pdf.transcript', [
            'students' => $rankedStudents,
            'subjects' => $subjects,
            'info' => [
                'year' => $yearName,
                'school_name' => 'Your School Name'
            ]
        ])->render();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_top' => 10,
            'margin_bottom' => 10,
            'margin_left' => 5,
            'margin_right' => 5,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                "battambang" => ["R" => "KhmerOSbattambang.ttf", "useOTL" => 0xFF],
                "muol" => ["R" => "KHMMOOL.TTF", "useOTL" => 0xFF],
            ],
            'default_font' => 'battambang'
        ]);

        $mpdf->WriteHTML($html);
        return $mpdf->Output("Score_Sheet.pdf", "I");
    }



    public function myTranscript()
    {


        // get info and id auth and studnt
        $user = Auth::user();
        if (!$user->student) {
            return redirect()->back()->with('error', 'Only students can access their transcript.');
        }

        // get id of studnt excmaple 1
        $student_id = $user->student->id;

        //get data studnt with infomatosn and ....
        $student = Student::with([
            'userInformation',
            'enrollments.curriculum.majorDegreeLevel.major.department.faculty',
            'enrollments.curriculum.majorDegreeLevel.degreeLevel',
            'enrollments.curriculum.curriculumSubjects',
            'academicYear'
        ])->findOrFail($student_id);

        // get data name កាចុញឈ្មោះ 
        $majorName = $student->enrollments->first()?->curriculum?->majorDegreeLevel?->major?->name ?? 'N/A';
        $degreeName = $student->enrollments->first()?->curriculum?->majorDegreeLevel?->degreeLevel?->name ?? 'N/A';
        $facultyName = $student->enrollments->first()?->curriculum?->majorDegreeLevel?->major?->department?->faculty?->name ?? 'N/A';
        $yearName = $student->academicYear?->name ?? 'N/A';
        $generationName = $student->academicYear?->generations ?? 'N/A';




        //ចាប់យកកាចុះឈ្មោះតែ១ទ
        $enrollmentIds = $student->enrollments->pluck('id');

        // sore of enroolment
        $rawScores = Score::with(['subject', 'scoreType', 'semester.academicYear', 'studentEnrollment'])
            ->whereIn('student_enrollment_id', $enrollmentIds)
            ->get();

        // (Evaluation compliance will be checked per teacher/form in the loop below)


        // Build a lookup map for CurriculumSubject (curriculum_id -> subject_id -> curriculumSubject)
        $csMap = [];
        foreach ($student->enrollments as $enrollment) {
            if ($enrollment->curriculum && $enrollment->curriculum->curriculumSubjects) {
                foreach ($enrollment->curriculum->curriculumSubjects as $cs) {
                    $csMap[$enrollment->curriculum_id][$cs->subject_id] = $cs;
                }
            }
        }

        // Fetch all relevant semesters (from enrollments and scores)
        $enrollmentSemIds = $student->enrollments->pluck('semester_id')->unique()->filter()->toArray();
        $scoreSemIds = $rawScores->pluck('semester_id')->unique()->filter()->toArray();
        $allSemIds = array_unique(array_merge($enrollmentSemIds, $scoreSemIds));

        $allSemesters = Semester::with('academicYear')->whereIn('id', $allSemIds)->get();

        // Pre-fetch all subjects in the curriculum + any subjects in scores
        $curriculumSubjectIds = collect($csMap)->flatMap(fn($subjects) => array_keys($subjects))->unique()->toArray();
        $scoreSubjectIds = $rawScores->pluck('subject_id')->unique()->toArray();
        $allPossibleSubjectIds = array_unique(array_merge($curriculumSubjectIds, $scoreSubjectIds));
        $allSubjects = \App\Models\Educational\Structure\Subject::whereIn('id', $allPossibleSubjectIds)->get()->keyBy('id');

        $grouped = $allSemesters->groupBy(function ($sem) {
            return $sem->academicYear->name ?? 'Unknown Year';
        })->map(function ($semestersInYear, $year) use ($rawScores, $csMap, $student, $allSubjects) {

            // Inside Year, Group by Semester ID for stable sorting
            $semesters = $semestersInYear->map(function ($semester) use ($rawScores, $csMap, $student, $allSubjects) {
                $semId = $semester->id;
                $scoresInSem = $rawScores->where('semester_id', $semId);
                $semName = $semester->name ?? 'Unknown Semester';
                $semDate = $semester->start_date ?? '';

                // Identify ALL subjects for this semester context (From Curriculum)
                $curriculumIdsInSem = $student->enrollments->where('semester_id', $semId)->pluck('curriculum_id')->unique();
                $curriculumSubjectIds = [];
                foreach ($curriculumIdsInSem as $cid) {
                    if (isset($csMap[$cid])) {
                        $curriculumSubjectIds = array_merge($curriculumSubjectIds, array_keys($csMap[$cid]));
                    }
                }

                $scoreSubjectIds = $scoresInSem->pluck('subject_id')->unique()->toArray();
                $allSubjectIdsInSem = array_unique(array_merge($curriculumSubjectIds, $scoreSubjectIds));

                // Check if all teachers in this semester have been evaluated
                $teachersInSem = $scoresInSem->pluck('teacher_id')->filter()->unique()->toArray();

                // Fallback 1: Get teachers from the Curriculum (since we follow Curriculum)
                if (empty($teachersInSem)) {
                    $curriculumIdsInSem = $student->enrollments->where('semester_id', $semId)->pluck('curriculum_id')->unique();
                    foreach ($curriculumIdsInSem as $cid) {
                        if (isset($csMap[$cid])) {
                            $teachersFromCs = collect($csMap[$cid])->pluck('teacher_id')->filter()->unique()->toArray();
                            $teachersInSem = array_unique(array_merge($teachersInSem, $teachersFromCs));
                        }
                    }
                }

                // Fallback 2: If still empty, find teachers from Timetable
                if (empty($teachersInSem)) {
                    $enrollment = $student->enrollments->where('semester_id', $semId)->first() ?? $student->enrollments->first();
                    if ($enrollment && $enrollment->curriculum) {
                        $teachersInSem = \App\Models\Educational\Timetable\Timetable::where('semester_id', $semId)
                            ->where('major_degree_level_id', $enrollment->curriculum->major_degree_level_id)
                            ->pluck('teacher_id')
                            ->filter()
                            ->unique()
                            ->toArray();
                    }
                }

                // Check if an active evaluation form exists for this context
                $activeForm = \App\Models\Educational\Evaluation\EvaluationForm::where('is_active', true)
                    ->where('academic_year_id', $semester->academic_year_id)
                    ->where('semester_id', $semId)
                    ->where(function ($q) use ($student, $semId) {
                        $enrollment = $student->enrollments->where('semester_id', $semId)->first() ?? $student->enrollments->first();
                        if ($enrollment && $enrollment->curriculum) {
                            $q->whereNull('major_degree_level_id')
                                ->orWhere('major_degree_level_id', $enrollment->curriculum->major_degree_level_id);
                        }
                    })
                    ->first();

                $hasActiveForm = !!$activeForm;
                $evaluationSlug = $activeForm?->slug;

                $needsEvaluation = false;
                if ($hasActiveForm && !empty($teachersInSem)) {
                    $userId = auth()->id();
                    foreach ($teachersInSem as $tId) {
                        $expectedToken = Evaluation::generateHashedToken(
                            $userId,
                            $tId,
                            $activeForm->id,
                            $activeForm->academic_year_id
                        );

                        if (!Evaluation::where('hashed_student_token', $expectedToken)->exists()) {
                            $needsEvaluation = true;
                            break;
                        }
                    }
                }


                $noEvaluationForm = !$hasActiveForm && !empty($teachersInSem);





                // Inside Semester, process each subject (even without scores)
                $subjects = collect($allSubjectIdsInSem)->map(function ($subjectId) use ($scoresInSem, $csMap, $student, $allSubjects) {
                    $subject = $allSubjects->get($subjectId);
                    if (!$subject)
                        return null;

                    $subjectScores = $scoresInSem->where('subject_id', $subjectId);

                    // Find the curriculum subject record to get credits
                    $cs = null;
                    foreach ($student->enrollments as $en) {
                        if (isset($csMap[$en->curriculum_id][$subjectId])) {
                            $cs = $csMap[$en->curriculum_id][$subjectId];
                            break;
                        }
                    }

                    // Filter: Only show subjects that exist in the curriculum
                    if (!$cs)
                        return null;

                    $credits = $cs->credit ?? 0;
                    $totalScore = $subjectScores->sum('score');

                    $details = $subjectScores->map(function ($s) {
                        return [
                            'type' => $s->scoreType->name ?? 'General',
                            'score' => $s->score,
                            'max' => $s->scoreType->max_score ?? 100
                        ];
                    });

                    return [
                        'subject' => $subject->name,
                        'credits' => $credits,
                        'score' => round($totalScore, 2),
                        'grade' => $this->calculateGrade($totalScore),
                        'gpa_point' => $this->calculateGPAPoint($totalScore),
                        'details' => $details
                    ];
                })->filter();

                $totalPoints = $subjects->sum(fn($s) => $s['gpa_point'] * $s['credits']);
                $totalCredits = $subjects->sum('credits');
                $gpa = $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0;

                $enrollment = $student->enrollments->firstWhere('semester_id', $semId) ?? $student->enrollments->first();
                $shiftId = $enrollment->curriculum->shift_id ?? null;
                $yearLevel = $enrollment->curriculum->year_level ?? null;

                return [
                    'semester_id' => $semId,
                    'semester_name' => $semName,
                    'start_date' => $semDate,
                    'academic_year_id' => $semester->academic_year_id ?? null,
                    'major_degree_level_id' => $student->enrollments->first()?->curriculum?->major_degree_level_id ?? null,
                    'study_shift_id' => $shiftId,
                    'year_level' => $yearLevel,
                    'gpa' => $gpa,
                    'credits' => $totalCredits,
                    'courses' => ($needsEvaluation || $noEvaluationForm) ? [] : $subjects->values(),
                    'needs_evaluation' => $needsEvaluation,
                    'no_evaluation_form' => $noEvaluationForm,
                    'evaluation_slug' => $evaluationSlug
                ];
            })->sortBy('start_date')->values();

            $annualCredits = $semesters->sum('credits');
            $allCoursesInYear = $semesters->pluck('courses')->flatten(1);
            $yearTotalPoints = $allCoursesInYear->sum(fn($c) => $c['gpa_point'] * $c['credits']);
            $annualGPA = $annualCredits > 0 ? round($yearTotalPoints / $annualCredits, 2) : 0;

            return [
                'year' => $year,
                'annual_gpa' => $annualGPA,
                'total_credits' => $annualCredits,
                'semester_count' => $semesters->count(),
                'semesters' => $semesters
            ];
        })->filter(function ($group) {
            return $group['year'] !== 'Unknown Year';
        })->sortBy('year')->values();

        return inertia('students/MyTranscript', [
            'student' => [
                'id' => $student->id,
                'name' => ($student->userInformation->latin_last_name ?? '') . ' ' . ($student->userInformation->latin_first_name ?? ''),
                'code' => $student->code,
                'major' => $majorName,
                'degree' => $degreeName,
                'faculty' => $facultyName,
                'year' => $yearName,
                'generation' => $generationName,
            ],
            'academic_history' => $grouped->values()
        ]);
    }

    public function show($student_id)
    {
        $this->authorizeStudentView($student_id);
        // 1. Fetch Student
        $student = Student::with([
            'userInformation',
            'enrollments.curriculum.majorDegreeLevel.major.department.faculty',
            'enrollments.curriculum.majorDegreeLevel.degreeLevel',
            'enrollments.curriculum.curriculumSubjects',
            'academicYear'
        ])->findOrFail($student_id);

        $majorName = $student->enrollments->first()?->curriculum?->majorDegreeLevel?->major?->name ?? 'N/A';
        $degreeName = $student->enrollments->first()?->curriculum?->majorDegreeLevel?->degreeLevel?->name ?? 'N/A';
        $facultyName = $student->enrollments->first()?->curriculum?->majorDegreeLevel?->major?->department?->faculty?->name ?? 'N/A';
        $yearName = $student->academicYear?->name ?? 'N/A';
        $generationName = $student->academicYear?->generations ?? 'N/A';



        // 2. Fetch Scores
        $enrollmentIds = $student->enrollments->pluck('id');

        $rawScores = Score::with(['subject', 'scoreType', 'semester.academicYear', 'studentEnrollment'])
            ->whereIn('student_enrollment_id', $enrollmentIds)
            ->get();

        // Build a lookup map for CurriculumSubject (curriculum_id -> subject_id -> curriculumSubject)
        $csMap = [];
        foreach ($student->enrollments as $enrollment) {
            if ($enrollment->curriculum && $enrollment->curriculum->curriculumSubjects) {
                foreach ($enrollment->curriculum->curriculumSubjects as $cs) {
                    $csMap[$enrollment->curriculum_id][$cs->subject_id] = $cs;
                }
            }
        }

        // Fetch all relevant semesters (from enrollments and scores)
        $enrollmentSemIds = $student->enrollments->pluck('semester_id')->unique()->filter()->toArray();
        $scoreSemIds = $rawScores->pluck('semester_id')->unique()->filter()->toArray();
        $allSemIds = array_unique(array_merge($enrollmentSemIds, $scoreSemIds));

        $allSemesters = Semester::with('academicYear')->whereIn('id', $allSemIds)->get();

        // Pre-fetch all subjects in the curriculum + any subjects in scores
        $curriculumSubjectIds = collect($csMap)->flatMap(fn($subjects) => array_keys($subjects))->unique()->toArray();
        $scoreSubjectIds = $rawScores->pluck('subject_id')->unique()->toArray();
        $allPossibleSubjectIds = array_unique(array_merge($curriculumSubjectIds, $scoreSubjectIds));
        $allSubjects = \App\Models\Educational\Structure\Subject::whereIn('id', $allPossibleSubjectIds)->get()->keyBy('id');

        $grouped = $allSemesters->groupBy(function ($sem) {
            return $sem->academicYear->name ?? 'Unknown Year';
        })->map(function ($semestersInYear, $year) use ($rawScores, $csMap, $student, $allSubjects) {

            // Inside Year, Group by Semester ID for stable sorting
            $semesters = $semestersInYear->map(function ($semester) use ($rawScores, $csMap, $student, $allSubjects) {
                $semId = $semester->id;
                $scoresInSem = $rawScores->where('semester_id', $semId);
                $semName = $semester->name ?? 'Unknown Semester';
                $semDate = $semester->start_date ?? '';

                // Identify ALL subjects for this semester context (From Curriculum)
                $curriculumIdsInSem = $student->enrollments->where('semester_id', $semId)->pluck('curriculum_id')->unique();
                $curriculumSubjectIds = [];
                foreach ($curriculumIdsInSem as $cid) {
                    if (isset($csMap[$cid])) {
                        $curriculumSubjectIds = array_merge($curriculumSubjectIds, array_keys($csMap[$cid]));
                    }
                }

                $scoreSubjectIds = $scoresInSem->pluck('subject_id')->unique()->toArray();
                $allSubjectIdsInSem = array_unique(array_merge($curriculumSubjectIds, $scoreSubjectIds));

                // Inside Semester, process each subject (even without scores)
                $subjects = collect($allSubjectIdsInSem)->map(function ($subjectId) use ($scoresInSem, $csMap, $student, $allSubjects) {
                    $subject = $allSubjects->get($subjectId);
                    if (!$subject)
                        return null;

                    $subjectScores = $scoresInSem->where('subject_id', $subjectId);

                    // Find the curriculum subject record to get credits
                    $cs = null;
                    foreach ($student->enrollments as $en) {
                        if (isset($csMap[$en->curriculum_id][$subjectId])) {
                            $cs = $csMap[$en->curriculum_id][$subjectId];
                            break;
                        }
                    }

                    // Filter: Only show subjects that exist in the curriculum
                    if (!$cs)
                        return null;

                    $credits = $cs->credit ?? 0;
                    $totalScore = $subjectScores->sum('score');

                    $details = $subjectScores->map(function ($s) {
                        return [
                            'type' => $s->scoreType->name ?? 'General',
                            'score' => $s->score,
                            'max' => $s->scoreType->max_score ?? 100
                        ];
                    });

                    return [
                        'subject' => $subject->name,
                        'credits' => $credits,
                        'score' => round($totalScore, 2),
                        'grade' => $this->calculateGrade($totalScore),
                        'gpa_point' => $this->calculateGPAPoint($totalScore),
                        'details' => $details
                    ];
                })->filter();

                // Calculate Semester GPA
                $totalPoints = $subjects->sum(fn($s) => $s['gpa_point'] * $s['credits']);
                $totalCredits = $subjects->sum('credits');
                $gpa = $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0;

                return [
                    'semester_name' => $semName,
                    'start_date' => $semDate,
                    'gpa' => $gpa,
                    'credits' => $totalCredits,
                    'courses' => $subjects->values()
                ];
            })->sortBy('start_date')->values();

            // Calculate Annual Summary
            $annualCredits = $semesters->sum('credits');

            // Re-calculate pure annual GPA
            $allCoursesInYear = $semesters->pluck('courses')->flatten(1);
            $yearTotalPoints = $allCoursesInYear->sum(fn($c) => $c['gpa_point'] * $c['credits']);
            $annualGPA = $annualCredits > 0 ? round($yearTotalPoints / $annualCredits, 2) : 0;

            return [
                'year' => $year,
                'annual_gpa' => $annualGPA,
                'total_credits' => $annualCredits,
                'semester_count' => $semesters->count(),
                'semesters' => $semesters
            ];
        })
            ->filter(function ($group) {
                // Optional: Remove groups where year is 'Unknown Year' if you want
                return $group['year'] !== 'Unknown Year';
            })
            ->sortBy('year')->values();

        return inertia('Educational/Score/Transcript/Show', [
            'student' => [
                'id' => $student->id,
                'name' => ($student->userInformation->latin_last_name ?? '') . ' ' . ($student->userInformation->latin_first_name ?? ''),
                'code' => $student->code,
                'major' => $majorName,
                'degree' => $degreeName,
                'faculty' => $facultyName,
                'year' => $yearName,
                'generation' => $generationName,


            ],
            'academic_history' => $grouped->values()
        ]);
    }

    public function showPdf($student_id)
    {
        $this->authorizeStudentView($student_id);
        // 1. Fetch Student
        $student = Student::with([
            'userInformation',
            'enrollments.curriculum.majorDegreeLevel.major',
            'enrollments.curriculum.curriculumSubjects'
        ])->findOrFail($student_id);

        $majorName = $student->enrollments->first()?->curriculum?->majorDegreeLevel?->major?->name ?? 'N/A';
        $degreeName = $student->enrollments->first()?->curriculum?->majorDegreeLevel?->degreeLevel?->name ?? 'N/A';

        // 2. Fetch Scores
        $enrollmentIds = $student->enrollments->pluck('id');

        $rawScores = Score::with(['subject', 'scoreType', 'semester.academicYear', 'studentEnrollment'])
            ->whereIn('student_enrollment_id', $enrollmentIds)
            ->get();

        // Check evaluation requirement for students
        $user = auth()->user();
        if ($user && $user->student && $user->student->id == $student_id && !$user->can('view_scores')) {
            foreach ($rawScores->groupBy('semester_id') as $semId => $scoresInSem) {
                $firstScore = $scoresInSem->first();

                // Find the active form for this semester context
                $activeForm = \App\Models\Educational\Evaluation\EvaluationForm::where('is_active', true)
                    ->where('academic_year_id', $firstScore->semester->academic_year_id)
                    ->where('semester_id', $semId)
                    ->where(function ($q) use ($student) {
                        $enrollment = $student->enrollments->first();
                        if ($enrollment && $enrollment->curriculum) {
                            $q->whereNull('major_degree_level_id')
                                ->orWhere('major_degree_level_id', $enrollment->curriculum->major_degree_level_id);
                        }
                    })
                    ->first();

                if (!$activeForm)
                    continue;

                $teachersInSem = $scoresInSem->pluck('teacher_id')->filter()->unique()->toArray();

                // Fallback: Timetable lookup
                if (empty($teachersInSem)) {
                    $enrollment = $student->enrollments->first();
                    if ($enrollment && $enrollment->curriculum) {
                        $teachersInSem = \App\Models\Educational\Timetable\Timetable::where('semester_id', $semId)
                            ->where('major_degree_level_id', $enrollment->curriculum->major_degree_level_id)
                            ->pluck('teacher_id')
                            ->filter()
                            ->unique()
                            ->toArray();
                    }
                }

                foreach ($teachersInSem as $tId) {
                    $expectedToken = Evaluation::generateHashedToken(
                        $user->id,
                        $tId,
                        $activeForm->id,
                        $activeForm->academic_year_id
                    );

                    if (!Evaluation::where('hashed_student_token', $expectedToken)->exists()) {
                        return response('សូមបំពេញការវាយតម្លៃគ្រូបង្រៀនជាមុនសិន ទើបអាចទាញយកព្រឹត្តិបត្រពិន្ទុបាន។', 403);
                    }
                }
            }
        }

        // Build lookup map
        $csMap = [];
        foreach ($student->enrollments as $enrollment) {
            if ($enrollment->curriculum && $enrollment->curriculum->curriculumSubjects) {
                foreach ($enrollment->curriculum->curriculumSubjects as $cs) {
                    $csMap[$enrollment->curriculum_id][$cs->subject_id] = $cs;
                }
            }
        }

        $grouped = $rawScores->groupBy(function ($score) {
            return $score->semester?->academicYear?->name ?? 'Unknown Year';
        })->map(function ($scoresInYear, $year) use ($csMap) {

            // Inside Year, Group by Semester ID
            $semesters = $scoresInYear->groupBy('semester_id')->map(function ($scoresInSem, $semId) use ($csMap) {

                $firstScore = $scoresInSem->first();
                $semName = $firstScore->semester->name ?? 'Unknown Semester';
                $semDate = $firstScore->semester->start_date ?? '';

                // Inside Semester, Group by Subject
                $subjects = $scoresInSem->groupBy('subject_id')->map(function ($subjectScores) use ($csMap) {
                    $firstScore = $subjectScores->first();
                    $subject = $firstScore->subject;
                    $enrollment = $firstScore->studentEnrollment;

                    if (!$subject)
                        return null;

                    // Curriculum Check
                    $cs = $csMap[$enrollment->curriculum_id ?? 0][$subject->id ?? 0] ?? null;
                    if (!$cs)
                        return null;

                    $credits = $cs->credit ?? 0;
                    $totalScore = $subjectScores->sum('score');

                    return [
                        'subject' => $subject->name,
                        'credits' => $credits,
                        'score' => round($totalScore, 2),
                        'grade' => $this->calculateGrade($totalScore),
                        'gpa_point' => $this->calculateGPAPoint($totalScore),
                    ];
                })->filter();

                // Calculate Semester GPA
                $totalPoints = $subjects->sum(fn($s) => $s['gpa_point'] * $s['credits']);
                $totalCredits = $subjects->sum('credits');
                $gpa = $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0;

                return [
                    'semester_name' => $semName,
                    'start_date' => $semDate,
                    'gpa' => $gpa,
                    'credits' => $totalCredits,
                    'courses' => $subjects->values()
                ];
            })->sortBy('start_date')->values();

            // Calculate Annual Summary
            $annualCredits = $semesters->sum('credits');
            $allCoursesInYear = $semesters->pluck('courses')->flatten(1);
            $yearTotalPoints = $allCoursesInYear->sum(fn($c) => $c['gpa_point'] * $c['credits']);
            $annualGPA = $annualCredits > 0 ? round($yearTotalPoints / $annualCredits, 2) : 0;

            return [
                'year' => $year,
                'annual_gpa' => $annualGPA,
                'total_credits' => $annualCredits,
                'semesters' => $semesters
            ];
        })->filter(function ($group) {
            return $group['year'] !== 'Unknown Year';
        })->sortByDesc('year')->values();

        // Compute overall cumulative GPA
        $allCourses = $grouped->pluck('semesters')->flatten(1)->pluck('courses')->flatten(1);
        $totalEarnedCredits = $allCourses->sum('credits');
        $totalGPAPoints = $allCourses->sum(fn($c) => $c['gpa_point'] * $c['credits']);
        $cumGPA = $totalEarnedCredits > 0 ? round($totalGPAPoints / $totalEarnedCredits, 2) : 0;

        $viewData = [
            'student' => [
                'id' => $student->id,
                'name_kh' => ($student->userInformation->last_name ?? '') . ' ' . ($student->userInformation->first_name ?? ''),
                'name_latin' => strtoupper(($student->userInformation->latin_last_name ?? '') . ' ' . ($student->userInformation->latin_first_name ?? '')),
                'code' => $student->code,
                'gender' => $student->userInformation->gender === 'Female' ? 'F' : 'M',
                'dob' => $student->userInformation->dob ? Carbon::parse($student->userInformation->dob)->format('d/m/Y') : '-',
                'major' => $majorName,
                'degree' => $degreeName,
            ],
            'academic_history' => $grouped,
            'cum_gpa' => $cumGPA,
            'total_credits' => $totalEarnedCredits
        ];

        // Ensure you have a blade file here!
        if (!view()->exists('Educational.pdf.transcript-single')) {
            return response('No PDF template found', 404);
        }

        $html = view('Educational.pdf.transcript-single', $viewData)->render();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-P',
            'margin_top' => 10,
            'margin_bottom' => 10,
            'margin_left' => 15,
            'margin_right' => 15,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                "battambang" => ["R" => "KhmerOSbattambang.ttf", "useOTL" => 0xFF],
                "muol" => ["R" => "KHMMOOL.TTF", "useOTL" => 0xFF],
            ],
            'default_font' => 'battambang'
        ]);

        $mpdf->WriteHTML($html);
        return $mpdf->Output("Transcript_{$student->code}.pdf", "I");
    }

    public function showPdfDetail($student_id)
    {
        $this->authorizeStudentView($student_id);
        // 1. Fetch Student
        $student = Student::with([
            'userInformation',
            'enrollments.curriculum.majorDegreeLevel.major',
            'enrollments.curriculum.curriculumSubjects'
        ])->findOrFail($student_id);

        $majorName = $student->enrollments->first()?->curriculum?->majorDegreeLevel?->major?->name ?? 'N/A';
        $degreeName = $student->enrollments->first()?->curriculum?->majorDegreeLevel?->degreeLevel?->name ?? 'N/A';

        // 2. Fetch Scores
        $enrollmentIds = $student->enrollments->pluck('id');

        $rawScores = Score::with(['subject', 'scoreType', 'semester.academicYear', 'studentEnrollment'])
            ->whereIn('student_enrollment_id', $enrollmentIds)
            ->get();

        // Check evaluation requirement for students
        $user = auth()->user();
        if ($user && $user->student && $user->student->id == $student_id && !$user->can('view_scores')) {
            foreach ($rawScores->groupBy('semester_id') as $semId => $scoresInSem) {
                $firstScore = $scoresInSem->first();

                // Find the active form for this semester context
                $activeForm = \App\Models\Educational\Evaluation\EvaluationForm::where('is_active', true)
                    ->where('academic_year_id', $firstScore->semester->academic_year_id)
                    ->where('semester_id', $semId)
                    ->where(function ($q) use ($student) {
                        $enrollment = $student->enrollments->first();
                        if ($enrollment && $enrollment->curriculum) {
                            $q->whereNull('major_degree_level_id')
                                ->orWhere('major_degree_level_id', $enrollment->curriculum->major_degree_level_id);
                        }
                    })
                    ->first();

                if (!$activeForm)
                    continue;

                $teachersInSem = $scoresInSem->pluck('teacher_id')->filter()->unique()->toArray();

                // Fallback: Timetable lookup
                if (empty($teachersInSem)) {
                    $enrollment = $student->enrollments->first();
                    if ($enrollment && $enrollment->curriculum) {
                        $teachersInSem = \App\Models\Educational\Timetable\Timetable::where('semester_id', $semId)
                            ->where('major_degree_level_id', $enrollment->curriculum->major_degree_level_id)
                            ->pluck('teacher_id')
                            ->filter()
                            ->unique()
                            ->toArray();
                    }
                }

                foreach ($teachersInSem as $tId) {
                    $expectedToken = Evaluation::generateHashedToken(
                        $user->id,
                        $tId,
                        $activeForm->id,
                        $activeForm->academic_year_id
                    );

                    if (!Evaluation::where('hashed_student_token', $expectedToken)->exists()) {
                        return response('សូមបំពេញការវាយតម្លៃគ្រូបង្រៀនជាមុនសិន ទើបអាចទាញយកព្រឹត្តិបត្រពិន្ទុលម្អិតបាន។', 403);
                    }
                }
            }
        }

        // Build lookup map
        $csMap = [];
        foreach ($student->enrollments as $enrollment) {
            if ($enrollment->curriculum && $enrollment->curriculum->curriculumSubjects) {
                foreach ($enrollment->curriculum->curriculumSubjects as $cs) {
                    $csMap[$enrollment->curriculum_id][$cs->subject_id] = $cs;
                }
            }
        }

        // Fetch all relevant semesters (from enrollments and scores)
        $enrollmentSemIds = $student->enrollments->pluck('semester_id')->unique()->filter()->toArray();
        $scoreSemIds = $rawScores->pluck('semester_id')->unique()->filter()->toArray();
        $allSemIds = array_unique(array_merge($enrollmentSemIds, $scoreSemIds));

        $allSemesters = Semester::with('academicYear')->whereIn('id', $allSemIds)->get();

        // Pre-fetch all subjects in the curriculum + any subjects in scores
        $curriculumSubjectIds = collect($csMap)->flatMap(fn($subjects) => array_keys($subjects))->unique()->toArray();
        $scoreSubjectIds = $rawScores->pluck('subject_id')->unique()->toArray();
        $allPossibleSubjectIds = array_unique(array_merge($curriculumSubjectIds, $scoreSubjectIds));
        $allSubjects = \App\Models\Educational\Structure\Subject::whereIn('id', $allPossibleSubjectIds)->get()->keyBy('id');

        $grouped = $allSemesters->groupBy(function ($sem) {
            return $sem->academicYear->name ?? 'Unknown Year';
        })->map(function ($semestersInYear, $year) use ($rawScores, $csMap, $student, $allSubjects) {

            $semesters = $semestersInYear->map(function ($semester) use ($rawScores, $csMap, $student, $allSubjects) {
                $semId = $semester->id;
                $scoresInSem = $rawScores->where('semester_id', $semId);
                $semName = $semester->name ?? 'Unknown Semester';
                $semDate = $semester->start_date ?? '';

                // Identify ALL subjects for this semester context (From Curriculum)
                $curriculumIdsInSem = $student->enrollments->where('semester_id', $semId)->pluck('curriculum_id')->unique();
                $curriculumSubjectIds = [];
                foreach ($curriculumIdsInSem as $cid) {
                    if (isset($csMap[$cid])) {
                        $curriculumSubjectIds = array_merge($curriculumSubjectIds, array_keys($csMap[$cid]));
                    }
                }

                $scoreSubjectIds = $scoresInSem->pluck('subject_id')->unique()->toArray();
                $allSubjectIdsInSem = array_unique(array_merge($curriculumSubjectIds, $scoreSubjectIds));

                $subjects = collect($allSubjectIdsInSem)->map(function ($subjectId) use ($scoresInSem, $csMap, $student, $allSubjects) {
                    $subject = $allSubjects->get($subjectId);
                    if (!$subject)
                        return null;

                    $subjectScores = $scoresInSem->where('subject_id', $subjectId);

                    // Find the curriculum subject record to get credits
                    $cs = null;
                    foreach ($student->enrollments as $en) {
                        if (isset($csMap[$en->curriculum_id][$subjectId])) {
                            $cs = $csMap[$en->curriculum_id][$subjectId];
                            break;
                        }
                    }

                    // Curriculum Check
                    if (!$cs)
                        return null;

                    $credits = $cs->credit ?? 0;
                    $totalScore = $subjectScores->sum('score');

                    // Detail breakdown
                    $details = $subjectScores->map(function ($s) {
                        return [
                            'type' => $s->scoreType->name ?? 'General',
                            'score' => $s->score,
                            'max' => $s->scoreType->max_score ?? 100
                        ];
                    });

                    return [
                        'subject' => $subject->name,
                        'credits' => $credits,
                        'score' => $totalScore,
                        'grade' => $this->calculateGrade($totalScore),
                        'gpa_point' => $this->calculateGPAPoint($totalScore),
                        'details' => $details
                    ];
                })->filter();

                $totalPoints = $subjects->sum(fn($s) => $s['gpa_point'] * $s['credits']);
                $totalCredits = $subjects->sum('credits');
                $gpa = $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0;

                return [
                    'semester_name' => $semName,
                    'start_date' => $semDate,
                    'gpa' => $gpa,
                    'credits' => $totalCredits,
                    'courses' => $subjects->values()
                ];
            })->sortBy('start_date')->values();

            $annualCredits = $semesters->sum('credits');
            $allCoursesInYear = $semesters->pluck('courses')->flatten(1);
            $yearTotalPoints = $allCoursesInYear->sum(fn($c) => $c['gpa_point'] * $c['credits']);
            $annualGPA = $annualCredits > 0 ? round($yearTotalPoints / $annualCredits, 2) : 0;

            return [
                'year' => $year,
                'annual_gpa' => $annualGPA,
                'total_credits' => $annualCredits,
                'semesters' => $semesters
            ];
        })->filter(function ($group) {
            return $group['year'] !== 'Unknown Year';
        })->sortByDesc('year')->values();

        $allCourses = $grouped->pluck('semesters')->flatten(1)->pluck('courses')->flatten(1);
        $totalEarnedCredits = $allCourses->sum('credits');
        $totalGPAPoints = $allCourses->sum(fn($c) => $c['gpa_point'] * $c['credits']);
        $cumGPA = $totalEarnedCredits > 0 ? round($totalGPAPoints / $totalEarnedCredits, 2) : 0;

        $viewData = [
            'student' => [
                'id' => $student->id,
                'name_kh' => ($student->userInformation->last_name ?? '') . ' ' . ($student->userInformation->first_name ?? ''),
                'name_latin' => strtoupper(($student->userInformation->latin_last_name ?? '') . ' ' . ($student->userInformation->latin_first_name ?? '')),
                'code' => $student->code,
                'gender' => $student->userInformation->gender === 'Female' ? 'F' : 'M',
                'dob' => $student->userInformation->dob ? Carbon::parse($student->userInformation->dob)->format('d/m/Y') : '-',
                'major' => $majorName,
                'degree' => $degreeName,
            ],
            'academic_history' => $grouped,
            'cum_gpa' => $cumGPA,
            'total_credits' => $totalEarnedCredits
        ];

        // Ensure you have a blade file here!
        if (!view()->exists('Educational.pdf.transcript-single-detail')) {
            return response('No PDF template found', 404);
        }

        $html = view('Educational.pdf.transcript-single-detail', $viewData)->render();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-P',
            'margin_top' => 10,
            'margin_bottom' => 10,
            'margin_left' => 15,
            'margin_right' => 15,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                "battambang" => ["R" => "KhmerOSbattambang.ttf", "useOTL" => 0xFF],
                "muol" => ["R" => "KHMMOOL.TTF", "useOTL" => 0xFF],
            ],
            'default_font' => 'battambang'
        ]);

        $mpdf->WriteHTML($html);
        return $mpdf->Output("Transcript_Detail_{$student->code}.pdf", "I");
    }







    private function generateTranscriptView($student_id)
    {
        // ... Your existing logic for Show ...
        // Just for context:
        $student = Student::with(['userInformation', 'enrollments.curriculum.majorDegreeLevel.major'])->findOrFail($student_id);
        $majorName = $student->enrollments->first()?->curriculum?->majorDegreeLevel?->major?->name ?? 'N/A';
        $enrollmentIds = $student->enrollments->pluck('id');
        $rawScores = Score::with(['subject', 'scoreType'])->whereIn('student_enrollment_id', $enrollmentIds)->get();

        // ... grouping logic ...
        // (Copy the grouping logic from previous answer)
        $grouped = $rawScores->groupBy(function ($score) {
            return 'Unknown Year';
        })->map(function ($scoresInYear) {
            // ... (rest of logic) ...
            // Simplified for this snippet placeholder
            return [];
        });

        // Placeholder return to prevent error in this snippet
        // Replace with your actual Return Inertia statement
        return inertia('Educational/Score/Transcript/Show', [
            'student' => ['name' => 'Demo', 'code' => '001', 'major' => 'IT'],
            'academic_history' => []
        ]);
    }







    public function apiMyTranscript()
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        if (!$user->student) {
            return response()->json(['message' => 'Student record not found'], 404);
        }

        $student_id = $user->student->id;

        // Fetch Student
        $student = Student::with([
            'userInformation',
            'enrollments.curriculum.majorDegreeLevel.major.department.faculty',
            'enrollments.curriculum.majorDegreeLevel.degreeLevel',
            'enrollments.curriculum.curriculumSubjects',
            'academicYear'
        ])->findOrFail($student_id);

        $majorName = $student->enrollments->first()?->curriculum?->majorDegreeLevel?->major?->name ?? 'N/A';
        $degreeName = $student->enrollments->first()?->curriculum?->majorDegreeLevel?->degreeLevel?->name ?? 'N/A';
        $facultyName = $student->enrollments->first()?->curriculum?->majorDegreeLevel?->major?->department?->faculty?->name ?? 'N/A';
        $yearName = $student->academicYear?->name ?? 'N/A';
        $generationName = $student->academicYear?->generations ?? 'N/A';

        // Fetch Scores
        $enrollmentIds = $student->enrollments->pluck('id');
        $rawScores = Score::with(['subject', 'scoreType', 'semester.academicYear', 'studentEnrollment'])
            ->whereIn('student_enrollment_id', $enrollmentIds)
            ->get();

        // (Evaluation compliance will be checked per teacher/form in the loop below)

        // Build lookup map
        $csMap = [];
        foreach ($student->enrollments as $enrollment) {
            if ($enrollment->curriculum && $enrollment->curriculum->curriculumSubjects) {
                foreach ($enrollment->curriculum->curriculumSubjects as $cs) {
                    $csMap[$enrollment->curriculum_id][$cs->subject_id] = $cs;
                }
            }
        }

        // Fetch all relevant semesters (from enrollments and scores)
        $enrollmentSemIds = $student->enrollments->pluck('semester_id')->unique()->filter()->toArray();
        $scoreSemIds = $rawScores->pluck('semester_id')->unique()->filter()->toArray();
        $allSemIds = array_unique(array_merge($enrollmentSemIds, $scoreSemIds));

        $allSemesters = Semester::with('academicYear')->whereIn('id', $allSemIds)->get();

        // Pre-fetch all subjects in the curriculum + any subjects in scores
        $curriculumSubjectIds = collect($csMap)->flatMap(fn($subjects) => array_keys($subjects))->unique()->toArray();
        $scoreSubjectIds = $rawScores->pluck('subject_id')->unique()->toArray();
        $allPossibleSubjectIds = array_unique(array_merge($curriculumSubjectIds, $scoreSubjectIds));
        $allSubjects = \App\Models\Educational\Structure\Subject::whereIn('id', $allPossibleSubjectIds)->get()->keyBy('id');

        $grouped = $allSemesters->groupBy(function ($sem) {
            return $sem->academicYear->name ?? 'Unknown Year';
        })->map(function ($semestersInYear, $year) use ($rawScores, $csMap, $student, $allSubjects) {
            $semesters = $semestersInYear->map(function ($semester) use ($rawScores, $csMap, $student, $allSubjects) {
                $semId = $semester->id;
                $scoresInSem = $rawScores->where('semester_id', $semId);
                $semName = $semester->name ?? 'Unknown Semester';
                $semDate = $semester->start_date ?? '';

                // Identify ALL subjects for this semester context (From Curriculum)
                $curriculumIdsInSem = $student->enrollments->where('semester_id', $semId)->pluck('curriculum_id')->unique();
                $curriculumSubjectIds = [];
                foreach ($curriculumIdsInSem as $cid) {
                    if (isset($csMap[$cid])) {
                        $curriculumSubjectIds = array_merge($curriculumSubjectIds, array_keys($csMap[$cid]));
                    }
                }

                $scoreSubjectIds = $scoresInSem->pluck('subject_id')->unique()->toArray();
                $allSubjectIdsInSem = array_unique(array_merge($curriculumSubjectIds, $scoreSubjectIds));

                // Evaluation Logic
                $teachersInSem = $scoresInSem->pluck('teacher_id')->filter()->unique()->toArray();

                // Fallback 1: Get teachers from the Curriculum
                if (empty($teachersInSem)) {
                    $curriculumIdsInSem = $student->enrollments->where('semester_id', $semId)->pluck('curriculum_id')->unique();
                    foreach ($curriculumIdsInSem as $cid) {
                        if (isset($csMap[$cid])) {
                            $teachersFromCs = collect($csMap[$cid])->pluck('teacher_id')->filter()->unique()->toArray();
                            $teachersInSem = array_unique(array_merge($teachersInSem, $teachersFromCs));
                        }
                    }
                }

                // Fallback 2: Timetable
                if (empty($teachersInSem)) {
                    $enrollment = $student->enrollments->where('semester_id', $semId)->first() ?? $student->enrollments->first();
                    if ($enrollment && $enrollment->curriculum) {
                        $teachersInSem = \App\Models\Educational\Timetable\Timetable::where('semester_id', $semId)
                            ->where('major_degree_level_id', $enrollment->curriculum->major_degree_level_id)
                            ->pluck('teacher_id')
                            ->filter()
                            ->unique()
                            ->toArray();
                    }
                }

                $activeForm = EvaluationForm::where('is_active', true)
                    ->where('academic_year_id', $semester->academic_year_id)
                    ->where('semester_id', $semId)
                    ->where(function ($q) use ($student, $semId) {
                        $enrollment = $student->enrollments->where('semester_id', $semId)->first() ?? $student->enrollments->first();
                        if ($enrollment && $enrollment->curriculum) {
                            $q->whereNull('major_degree_level_id')
                                ->orWhere('major_degree_level_id', $enrollment->curriculum->major_degree_level_id);
                        }
                    })
                    ->first();

                $hasActiveForm = !!$activeForm;
                $evaluationSlug = $activeForm?->slug;

                // If any teacher is not evaluated, block the semester's scores
                $needsEvaluation = false;
                if ($hasActiveForm && !empty($teachersInSem)) {
                    $userId = auth()->id();
                    foreach ($teachersInSem as $tId) {
                        $expectedToken = Evaluation::generateHashedToken(
                            $userId,
                            $tId,
                            $activeForm->id,
                            $activeForm->academic_year_id
                        );

                        if (!Evaluation::where('hashed_student_token', $expectedToken)->exists()) {
                            $needsEvaluation = true;
                            break;
                        }
                    }
                }
                $noEvaluationForm = !$hasActiveForm && !empty($teachersInSem);

                $subjects = collect($allSubjectIdsInSem)->map(function ($subjectId) use ($scoresInSem, $csMap, $student, $allSubjects) {
                    $subject = $allSubjects->get($subjectId);
                    if (!$subject)
                        return null;

                    $subjectScores = $scoresInSem->where('subject_id', $subjectId);

                    // Find the curriculum subject record to get credits
                    $cs = null;
                    foreach ($student->enrollments as $en) {
                        if (isset($csMap[$en->curriculum_id][$subjectId])) {
                            $cs = $csMap[$en->curriculum_id][$subjectId];
                            break;
                        }
                    }

                    if (!$cs)
                        return null;

                    $credits = $cs->credit ?? 0;
                    $totalScore = $subjectScores->sum('score');

                    return [
                        'subject' => $subject->name,
                        'credits' => $credits,
                        'score' => round($totalScore, 2),
                        'grade' => $this->calculateGrade($totalScore),
                        'gpa_point' => $this->calculateGPAPoint($totalScore),
                    ];
                })->filter();

                $totalPoints = $subjects->sum(fn($s) => $s['gpa_point'] * $s['credits']);
                $totalCredits = $subjects->sum('credits');
                $gpa = $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0;

                return [
                    'semester_id' => $semId,
                    'semester_name' => $semName,
                    'start_date' => $semDate,
                    'academic_year_id' => $firstScore->semester->academic_year_id ?? null,
                    'major_degree_level_id' => $student->enrollments->first()?->curriculum?->major_degree_level_id ?? null,
                    'gpa' => $gpa,
                    'credits' => $totalCredits,
                    'courses' => ($needsEvaluation || $noEvaluationForm) ? [] : $subjects->values(),
                    'needs_evaluation' => $needsEvaluation,
                    'no_evaluation_form' => $noEvaluationForm,
                    'evaluation_slug' => $evaluationSlug
                ];
            })->sortBy('start_date')->values();

            $annualCredits = $semesters->sum('credits');
            $allCoursesInYear = $semesters->pluck('courses')->flatten(1);
            $yearTotalPoints = $allCoursesInYear->sum(fn($c) => $c['gpa_point'] * $c['credits']);
            $annualGPA = $annualCredits > 0 ? round($yearTotalPoints / $annualCredits, 2) : 0;

            return [
                'year' => $year,
                'annual_gpa' => $annualGPA,
                'total_credits' => $annualCredits,
                'semester_count' => $semesters->count(),
                'semesters' => $semesters
            ];
        })->filter(fn($group) => $group['year'] !== 'Unknown Year')->sortByDesc('year')->values();

        return response()->json([
            'student' => [
                'id' => $student->id,
                'name' => ($student->userInformation->latin_last_name ?? '') . ' ' . ($student->userInformation->latin_first_name ?? ''),
                'code' => $student->code,
                'major' => $majorName,
                'degree' => $degreeName,
                'faculty' => $facultyName,
                'year' => $yearName,
                'generation' => $generationName,
            ],
            'academic_history' => $grouped
        ]);
    }

    private function calculateGrade($score)
    {
        if ($score >= 85)
            return 'A';
        if ($score >= 80)
            return 'B+';
        if ($score >= 70)
            return 'B';
        if ($score >= 65)
            return 'C+';
        if ($score >= 50)
            return 'C';
        if ($score >= 45)
            return 'D';
        if ($score >= 40)
            return 'E';
        return 'F';
    }

    private function calculateGPAPoint($score)
    {
        if ($score >= 85)
            return 4.0;
        if ($score >= 80)
            return 3.5;
        if ($score >= 70)
            return 3.0;
        if ($score >= 65)
            return 2.5;
        if ($score >= 50)
            return 2.0;
        if ($score >= 45)
            return 1.5;
        if ($score >= 40)
            return 1.0;
        return 0.0;
    }

    public function apiMyTranscriptPdf(Request $request)
    {
        // For API download, we allow token in query for browser access
        if ($request->has('token')) {
            $token = $request->token;
            if (str_contains($token, '|')) {
                $token = explode('|', $token)[1];
            }
            $user = \App\Models\User::whereHas('tokens', function ($q) use ($token) {
                $q->where('token', hash('sha256', $token));
            })->first();
            if ($user)
                auth()->login($user);
        }

        $user = auth()->user();
        if (!$user || !$user->student) {
            return response()->json(['error' => 'Unauthorized or student record not found'], 403);
        }

        return $this->showPdf($user->student->id);
    }
}
