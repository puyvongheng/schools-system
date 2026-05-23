<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Curriculum\CurriculumSubject;
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Teacher\TeacherAttendance;
use App\Models\Educational\Student\StudentAttendance;
use App\Models\Educational\Score\Score;
use App\Models\Educational\Score\ScoreType;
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
        
        $availableAcademicYears = AcademicYear::whereHas('curriculums.curriculumSubjects', function($q) use ($teacher) {
            $q->where('teacher_id', $teacher->id);
        })->get();

        $availableSemesters = Semester::whereHas('curriculums.curriculumSubjects', function($q) use ($teacher) {
            $q->where('teacher_id', $teacher->id);
        })->get();

        // Get unique curriculums where this teacher teaches
        $curriculums = Curriculum::whereHas('curriculumSubjects', function($q) use ($teacher) {
                $q->where('teacher_id', $teacher->id);
            })
            ->when($request->academic_year_id, function($q, $id) {
                $q->where('academic_year_id', $id);
            })
            ->when($request->semester_id, function($q, $id) {
                $q->where('semester_id', $id);
            })
            ->with(['academicYear', 'semester', 'generation', 'studyShift', 'majorDegreeLevel.major'])
            ->get();

        $targetCurriculumId = $request->curriculum_id ?: $curriculums->first()?->id;
        $activeCurriculum = Curriculum::with(['academicYear', 'semester', 'generation', 'studyShift', 'majorDegreeLevel.major'])->find($targetCurriculumId);

        $students = [];
        if ($targetCurriculumId) {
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
                ->paginate(20);

            $students->setCollection(
                collect($students->items())->map(function ($student) {
                    $userId = $student->userInformation?->user_id;
                    return array_merge($student->toArray(), [
                        'last_seen_at' => $userId ? \Illuminate\Support\Facades\Cache::get('user-last-seen-' . $userId) : null,
                    ]);
                })
            );
        }

        return Inertia::render('teachers/StudentList', [
            'students' => $students,
            'classes' => $curriculums,
            'activeClass' => $activeCurriculum,
            'academicYears' => $availableAcademicYears,
            'semesters' => $availableSemesters,
            'filters' => $request->all(['curriculum_id', 'search', 'academic_year_id', 'semester_id'])
        ]);
    }

    public function exportStudents(Request $request)
    {
        $teacher = $this->getTeacher();
        $format  = $request->format ?? 'xlsx';

        // Resolve the target curriculum
        $curriculums = Curriculum::whereHas('curriculumSubjects', fn($q) => $q->where('teacher_id', $teacher->id))
            ->when($request->academic_year_id, fn($q, $id) => $q->where('academic_year_id', $id))
            ->when($request->semester_id,      fn($q, $id) => $q->where('semester_id', $id))
            ->with(['academicYear', 'semester', 'generation', 'studyShift', 'majorDegreeLevel.major'])
            ->get();

        $targetId = $request->curriculum_id ?: $curriculums->first()?->id;
        $activeCurriculum = Curriculum::with(['academicYear', 'semester', 'generation', 'studyShift', 'majorDegreeLevel.major'])
            ->find($targetId);

        // Fetch ALL students (no pagination) for export
        $students = collect();
        if ($targetId) {
            $students = Student::whereHas('enrollments', fn($q) => $q->where('curriculum_id', $targetId))
                ->with(['userInformation'])
                ->orderBy('code')
                ->get()
                ->map(fn($s) => [
                    'code'       => $s->code,
                    'full_name'  => $s->userInformation?->full_name,
                    'latin_name' => $s->userInformation?->latin_full_name,
                    'gender'     => $s->userInformation?->gender,
                    'phone'      => $s->userInformation?->phone,
                    'email'      => $s->userInformation?->email,
                ]);
        }

        $filename = 'student_list_' . date('Ymd_His');

        if ($format === 'pdf') {
            $html = view('Educational.pdf.teacher.student_list', [
                'students'    => $students,
                'major'       => $activeCurriculum?->majorDegreeLevel?->major?->name ?? 'N/A',
                'academicYear'=> $activeCurriculum?->academicYear?->name ?? 'N/A',
                'semester'    => $activeCurriculum?->semester?->name ?? 'N/A',
                'generation'  => $activeCurriculum?->generation?->name ?? 'N/A',
                'studyShift'  => $activeCurriculum?->studyShift?->name ?? 'N/A',
                'yearLevel'   => $activeCurriculum?->year_level ?? 'N/A',
                'exportedBy'  => auth()->user()->email ?? 'Teacher',
                'date'        => now()->format('d/m/Y'),
            ])->render();

            $mpdf = \App\Services\PdfService::createMpdf(['format' => 'A4-L']);
            $mpdf->SetTitle('Student List');
            $mpdf->WriteHTML($html);
            return $mpdf->Output($filename . '.pdf', 'I');
        }

        // Excel / CSV
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\StudentListExport($students),
            $filename . '.' . $format,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function scores(Request $request)
    {

        $teacher = $this->getTeacher();
        
        $availableAcademicYears = AcademicYear::whereHas('curriculums.curriculumSubjects', function($q) use ($teacher) {
            $q->where('teacher_id', $teacher->id);
        })->get();

        $availableSemesters = Semester::whereHas('curriculums.curriculumSubjects', function($q) use ($teacher) {
            $q->where('teacher_id', $teacher->id);
        })->get();

        $curriculumSubjects = CurriculumSubject::where('teacher_id', $teacher->id)
            ->when($request->academic_year_id, function($q, $id) {
                $q->whereHas('curriculum', fn($cq) => $cq->where('academic_year_id', $id));
            })
            ->when($request->semester_id, function($q, $id) {
                $q->whereHas('curriculum', fn($cq) => $cq->where('semester_id', $id));
            })
            ->with([
                'curriculum.academicYear', 
                'curriculum.semester', 
                'curriculum.generation',
                'curriculum.studyShift',
                'curriculum.majorDegreeLevel.major', 
                'subject'
            ])
            ->get();

        $targetCurriculumSubjectId = $request->curriculum_subject_id ?: $curriculumSubjects->first()?->id;
        $activeCS = CurriculumSubject::with([
            'curriculum.academicYear', 
            'curriculum.semester', 
            'curriculum.generation',
            'curriculum.studyShift',
            'curriculum.majorDegreeLevel.major', 
            'subject'
        ])->find($targetCurriculumSubjectId);

        $students = [];
        $scoreTypes = ScoreType::orderBy('id')->get();
        
        if ($activeCS) {
            $students = Student::whereHas('enrollments', function ($q) use ($activeCS) {
                    $q->where('curriculum_id', $activeCS->curriculum_id);
                })
                ->with(['userInformation', 'enrollments' => function($q) use ($activeCS) {
                    $q->where('curriculum_id', $activeCS->curriculum_id);
                }])
                ->get()
                ->map(function($student) use ($activeCS, $scoreTypes) {
                    $enrollment = $student->enrollments->first();
                    $enrollmentId = $enrollment?->id;
                    
                    $existingScores = Score::where('student_enrollment_id', $enrollmentId)
                        ->where('subject_id', $activeCS->subject_id)
                        ->get();
                    
                    $scoreData = [];
                    foreach ($scoreTypes as $type) {
                        $scoreData[$type->id] = $existingScores->firstWhere('score_type_id', $type->id)?->score;
                    }
                    
                    $userId = $student->userInformation?->user_id;
                    return [
                        'id' => $student->id,
                        'enrollment_id' => $enrollmentId,
                        'user_id' => $userId,
                        'code' => $student->code,
                        'full_name' => $student->userInformation?->full_name,
                        'avatar' => $student->userInformation?->avatar,
                        'last_seen_at' => $userId ? \Illuminate\Support\Facades\Cache::get('user-last-seen-' . $userId) : null,
                        'scores' => $scoreData,
                    ];
                });
        }

        return Inertia::render('teachers/StudentScore', [
            'students' => $students,
            'scoreTypes' => $scoreTypes,
            'classes' => $curriculumSubjects,
            'activeClass' => $activeCS,
            'academicYears' => $availableAcademicYears,
            'semesters' => $availableSemesters,
            'filters' => $request->all(['curriculum_subject_id', 'academic_year_id', 'semester_id'])
        ]);
    }

    public function exportScores(Request $request)
    {
        $teacher = $this->getTeacher();
        $format  = $request->format ?? 'xlsx';

        $curriculumSubjects = CurriculumSubject::where('teacher_id', $teacher->id)
            ->when($request->academic_year_id, fn($q, $id) => $q->whereHas('curriculum', fn($cq) => $cq->where('academic_year_id', $id)))
            ->when($request->semester_id,      fn($q, $id) => $q->whereHas('curriculum', fn($cq) => $cq->where('semester_id', $id)))
            ->with(['curriculum.academicYear', 'curriculum.semester', 'curriculum.generation', 'curriculum.studyShift', 'curriculum.majorDegreeLevel.major', 'subject'])
            ->get();

        $targetCSId = $request->curriculum_subject_id ?: $curriculumSubjects->first()?->id;
        $activeCS   = CurriculumSubject::with([
            'curriculum.academicYear', 'curriculum.semester',
            'curriculum.generation',  'curriculum.studyShift',
            'curriculum.majorDegreeLevel.major', 'subject'
        ])->find($targetCSId);

        $scoreTypes = ScoreType::orderBy('id')->get();
        $students   = collect();

        if ($activeCS) {
            $students = Student::whereHas('enrollments', fn($q) => $q->where('curriculum_id', $activeCS->curriculum_id))
                ->with(['userInformation', 'enrollments' => fn($q) => $q->where('curriculum_id', $activeCS->curriculum_id)])
                ->get()
                ->map(function ($student) use ($activeCS, $scoreTypes) {
                    $enrollment   = $student->enrollments->first();
                    $enrollmentId = $enrollment?->id;
                    $existingScores = \App\Models\Educational\Score\Score::where('student_enrollment_id', $enrollmentId)
                        ->where('subject_id', $activeCS->subject_id)
                        ->get();

                    $scoreData = [];
                    foreach ($scoreTypes as $type) {
                        $scoreData[$type->id] = $existingScores->firstWhere('score_type_id', $type->id)?->score;
                    }
                    return [
                        'id'        => $student->id,
                        'code'      => $student->code,
                        'full_name' => $student->userInformation?->full_name,
                        'scores'    => $scoreData,
                    ];
                });
        }

        $filename    = 'student_scores_' . date('Ymd_His');
        $subjectName = $activeCS?->subject?->name ?? 'N/A';

        if ($format === 'pdf') {
            $html = view('Educational.pdf.teacher.student_scores', [
                'students'     => $students,
                'scoreTypes'   => $scoreTypes,
                'subjectName'  => $subjectName,
                'academicYear' => $activeCS?->curriculum?->academicYear?->name ?? 'N/A',
                'semester'     => $activeCS?->curriculum?->semester?->name ?? 'N/A',
                'major'        => $activeCS?->curriculum?->majorDegreeLevel?->major?->name ?? 'N/A',
                'generation'   => $activeCS?->curriculum?->generation?->name ?? 'N/A',
                'studyShift'   => $activeCS?->curriculum?->studyShift?->name ?? 'N/A',
                'exportedBy'   => auth()->user()->email ?? 'Teacher',
                'date'         => now()->format('d/m/Y'),
            ])->render();

            $mpdf = \App\Services\PdfService::createMpdf(['format' => 'A4-L']);
            $mpdf->SetTitle('Student Score Report');
            $mpdf->WriteHTML($html);
            return $mpdf->Output($filename . '.pdf', 'I');
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\StudentScoreExport($students, $scoreTypes, $subjectName),
            $filename . '.' . $format,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function storeScores(Request $request)
    {
        $request->validate([
            'curriculum_subject_id' => 'required|exists:curriculum_subjects,id',
            'scores' => 'required|array',
        ]);

        $teacher = $this->getTeacher();
        $cs = CurriculumSubject::with(['curriculum', 'subject'])->findOrFail($request->curriculum_subject_id);
        foreach ($request->scores as $studentId => $types) {
            $student = Student::with('userInformation')->findOrFail($studentId);
            $enrollment = $student->enrollments()->where('curriculum_id', $cs->curriculum_id)->first();
            
            if (!$enrollment) continue;

            $updated = false;

            foreach ($types as $typeId => $value) {
                if ($value === null || $value === '') {
                    // Optionally delete if exists, or skip
                    Score::where([
                        'student_enrollment_id' => $enrollment->id,
                        'subject_id' => $cs->subject_id,
                        'score_type_id' => $typeId,
                    ])->delete();
                    continue;
                }
                Score::updateOrCreate(
                    [
                        'student_enrollment_id' => $enrollment->id,
                        'subject_id' => $cs->subject_id,
                        'score_type_id' => $typeId,
                    ],
                    [
                        'score' => $value,
                        'teacher_id' => $teacher->id,
                        'created_by_id' => Auth::id(),
                    ]
                );
                $updated = true;
            }
            if ($updated && $student->userInformation?->telegramChat?->chat_id) {
                try {
                    \App\Services\Notification\TelegramFluent::make()
                        ->chat($student->userInformation->telegramChat->chat_id)
                        ->title("🎓 Score Update")
                        ->message("Your scores for '{$cs->subject->name}' have been updated.")
                        ->footer("Teacher Portal")
                        ->send();
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Failed to send telegram score notification: ' . $e->getMessage());
                }
            }
        }

        return redirect()->back()->with('success', 'Scores updated successfully.');
    }

    public function attendance(Request $request)
    {
        $teacher = $this->getTeacher();
        
        $availableAcademicYears = AcademicYear::whereHas('curriculums.curriculumSubjects', function($q) use ($teacher) {
            $q->where('teacher_id', $teacher->id);
        })->get();

        $availableSemesters = Semester::whereHas('curriculums.curriculumSubjects', function($q) use ($teacher) {
            $q->where('teacher_id', $teacher->id);
        })->get();

        $curriculumSubjects = CurriculumSubject::where('teacher_id', $teacher->id)
            ->when($request->academic_year_id, function($q, $id) {
                $q->whereHas('curriculum', fn($cq) => $cq->where('academic_year_id', $id));
            })
            ->when($request->semester_id, function($q, $id) {
                $q->whereHas('curriculum', fn($cq) => $cq->where('semester_id', $id));
            })
            ->with([
                'curriculum.academicYear', 
                'curriculum.semester', 
                'curriculum.generation',
                'curriculum.studyShift',
                'curriculum.majorDegreeLevel.major', 
                'subject'
            ])
            ->get();

        $targetCurriculumSubjectId = $request->curriculum_subject_id ?: $curriculumSubjects->first()?->id;
        $activeCS = CurriculumSubject::with([
            'curriculum.academicYear', 
            'curriculum.semester', 
            'curriculum.generation',
            'curriculum.studyShift',
            'curriculum.majorDegreeLevel.major', 
            'subject'
        ])->find($targetCurriculumSubjectId);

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
            'academicYears' => $availableAcademicYears,
            'semesters' => $availableSemesters,
            'filters' => $request->all(['curriculum_subject_id', 'month', 'academic_year_id', 'semester_id'])
        ]);
    }
    public function myAttendance(Request $request)
    {
        $teacher = $this->getTeacher();
        
        $availableAcademicYears = AcademicYear::whereHas('curriculums.curriculumSubjects', function($q) use ($teacher) {
            $q->where('teacher_id', $teacher->id);
        })->get();

        $availableSemesters = Semester::whereHas('curriculums.curriculumSubjects', function($q) use ($teacher) {
            $q->where('teacher_id', $teacher->id);
        })->get();

        $filters = $request->only(['academic_year_id', 'semester_id', 'month', 'subject_id']);
        
        if (empty($filters['month'])) {
            $filters['month'] = now()->format('Y-m');
        }

        $year = substr($filters['month'], 0, 4);
        $monthNum = substr($filters['month'], 5, 2);

        $attendances = TeacherAttendance::where('teacher_id', $teacher->id)
            ->when($filters['academic_year_id'] ?? null, fn($q, $id) => $q->where('academic_year_id', $id))
            ->when($filters['semester_id'] ?? null, fn($q, $id) => $q->where('semester_id', $id))
            ->when($filters['subject_id'] ?? null, fn($q, $id) => $q->where('subject_id', $id))
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $monthNum)
            ->with(['subject', 'academicYear', 'semester', 'majorDegreeLevel.major'])
            ->orderBy('attendance_date', 'desc')
            ->get();

        // Get subjects taught by this teacher for filtering
        $subjects = CurriculumSubject::where('teacher_id', $teacher->id)
            ->with('subject')
            ->get()
            ->pluck('subject')
            ->unique('id');

        // Summary Statistics
        $stats = [
            'total_sessions' => $attendances->count(),
            'total_minutes' => $attendances->sum('duration_minutes'),
            'present' => $attendances->where('status', 'present')->count(),
            'absent' => $attendances->where('status', 'absent')->count(),
        ];

        return Inertia::render('teachers/MyAttendance', [
            'attendances' => $attendances,
            'academicYears' => $availableAcademicYears,
            'semesters' => $availableSemesters,
            'subjects' => $subjects,
            'filters' => $filters,
            'stats' => $stats,
            'teacher' => $teacher->load('userInformation')
        ]);
    }
}

