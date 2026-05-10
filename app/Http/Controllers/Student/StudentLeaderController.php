<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Educational\Curriculum\CurriculumLeader;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class StudentLeaderController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->student) {
            abort(403, 'Unauthorized');
        }

        $leadershipPositions = CurriculumLeader::with(['curriculum.academicYear', 'curriculum.semester', 'curriculum.majorDegreeLevel.major'])
            ->where('student_id', $user->student->id)
            ->where('is_active', true)
            ->get();

        if ($leadershipPositions->isEmpty()) {
            return redirect()->route('dashboard.students')->with('error', 'You are not assigned as a leader for any class.');
        }

        return Inertia::render('students/Leader/LeaderBoard', [
            'leadershipPositions' => $leadershipPositions,
            'student' => $user->student->load('userInformation')
        ]);
    }

    public function scores(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $student = $user->student;

        // Get all active leadership positions
        $positions = CurriculumLeader::where('student_id', $student->id)
            ->where('is_active', true)
            ->pluck('curriculum_id');

        $targetCurriculumId = $request->curriculum_id ?: $positions->first();

        if (!$targetCurriculumId) {
            abort(403, 'Unauthorized');
        }

        $leadership = CurriculumLeader::where('student_id', $student->id)
            ->where('curriculum_id', $targetCurriculumId)
            ->where('is_active', true)
            ->with(['curriculum.subjects', 'curriculum.academicYear'])
            ->firstOrFail();

        $curriculum = $leadership->curriculum;
        
        // Get all available score periods for this academic year
        $periods = \App\Models\Educational\Score\ScorePeriod::where('academic_year_id', $curriculum->academic_year_id)
            ->where('is_active', true)
            ->get();

        // Get all subjects in this curriculum
        $subjects = $curriculum->subjects;

        // Get score types for the table headers
        $scoreTypes = \App\Models\Educational\Score\ScoreType::all();

        $ranking = null;
        $filters = $request->only(['subject_id', 'score_period_id', 'search']);

        if ($request->has('subject_id')) {
            $ranking = \App\Models\Educational\Score\Score::getRanking([
                'academic_year_id' => $curriculum->academic_year_id,
                'major_degree_level_id' => $curriculum->major_degree_level_id,
                'semester_id' => $curriculum->semester_id,
                'year_level' => $curriculum->year_level,
                'shift_id' => $curriculum->shift_id,
                'subject_id' => $request->subject_id,
                'score_period_id' => $request->score_period_id ?? ($periods->first()?->id),
                'search' => $request->search
            ], $scoreTypes);
        }

        return Inertia::render('students/Leader/LeaderScore', [
            'curriculum' => $curriculum,
            'leadershipPositions' => CurriculumLeader::where('student_id', $student->id)->where('is_active', true)->with(['curriculum.academicYear', 'curriculum.semester'])->get(),
            'subjects' => $subjects,
            'periods' => $periods,
            'scoreTypes' => $scoreTypes,
            'ranking' => $ranking,
            'filters' => array_merge($filters, ['curriculum_id' => $targetCurriculumId])
        ]);
    }

    public function timetables(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $student = $user->student;

        // Get all active leadership positions
        $positions = CurriculumLeader::where('student_id', $student->id)
            ->where('is_active', true)
            ->pluck('curriculum_id');

        $targetCurriculumId = $request->curriculum_id ?: $positions->first();

        $leadership = CurriculumLeader::where('student_id', $student->id)
            ->where('curriculum_id', $targetCurriculumId)
            ->where('is_active', true)
            ->with(['curriculum.academicYear', 'curriculum.semester', 'curriculum.studyShift'])
            ->firstOrFail();

        $curriculum = $leadership->curriculum;

        // Reuse Timetable filter logic but forced to this curriculum
        $request->merge([
            'academic_years_id' => $curriculum->academic_year_id,
            'semester_id' => $curriculum->semester_id,
            'major_degree_level_id' => $curriculum->major_degree_level_id,
            'shift_id' => $curriculum->shift_id,
            'year_level' => $curriculum->year_level,
            'generation_id' => $curriculum->generation_id,
        ]);

        $timeSlots = \App\Models\Educational\Timetable\TimeSlot::getCachedList($curriculum->shift_id);
        $timetables = \App\Models\Educational\Timetable\Timetable::filter($request->all())
            ->with(['teacher.userInformation', 'room', 'subject', 'timeSlot'])
            ->get();

        $grouped = [];
        foreach ($timeSlots as $ts) {
            $timeKey = substr($ts->session_time_start, 0, 5) . ' - ' . substr($ts->session_time_end, 0, 5);
            if (!isset($grouped[$timeKey])) {
                $grouped[$timeKey] = ['time' => $timeKey, 'days' => []];
            }
            $matches = $timetables->filter(fn($t) => $t->time_slots_id == $ts->id)->values();
            $grouped[$timeKey]['days'][$ts->session_day] = $matches->isNotEmpty() ? $matches->map(fn($m) => [
                'subject' => $m->subject->name ?? '-',
                'teacher' => $m->teacher->userInformation->full_name ?? '-',
                'room' => $m->room->name ?? '-',
            ])->toArray() : null;
        }

        return Inertia::render('students/Leader/LeaderTimetable', [
            'curriculum' => $curriculum,
            'leadershipPositions' => CurriculumLeader::where('student_id', $student->id)->where('is_active', true)->with(['curriculum.academicYear', 'curriculum.semester'])->get(),
            'grouped' => $grouped,
            'timeSlots' => $timeSlots,
            'filters' => array_merge($request->all(), ['curriculum_id' => $targetCurriculumId])
        ]);
    }

    public function teacherAttendance(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $student = $user->student;

        // Get all active leadership positions
        $positions = CurriculumLeader::where('student_id', $student->id)
            ->where('is_active', true)
            ->pluck('curriculum_id');

        $targetCurriculumId = $request->curriculum_id ?: $positions->first();

        $leadership = CurriculumLeader::where('student_id', $student->id)
            ->where('curriculum_id', $targetCurriculumId)
            ->where('is_active', true)
            ->with(['curriculum.academicYear', 'curriculum.subjects'])
            ->firstOrFail();

        $curriculum = $leadership->curriculum;
        $monthStr = $request->input('month', now()->format('Y-m'));
        $year = substr($monthStr, 0, 4);
        $monthNum = substr($monthStr, 5, 2);

        $attendances = \App\Models\Educational\Teacher\TeacherAttendance::with(['teacher.userInformation', 'subject'])
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $monthNum)
            ->where([
                'major_degree_level_id' => $curriculum->major_degree_level_id,
                'academic_year_id' => $curriculum->academic_year_id,
                'shift_id' => $curriculum->shift_id,
                'year_level' => $curriculum->year_level,
                'generation_id' => $curriculum->generation_id,
            ])
            ->when($request->subject_id, fn($q) => $q->where('subject_id', $request->subject_id))
            ->orderBy('attendance_date', 'desc')
            ->get();

        $sessionProgress = null;
        if ($request->filled('subject_id')) {
            $curriculumSubject = \App\Models\Educational\Curriculum\CurriculumSubject::where([
                'curriculum_id' => $curriculum->id,
                'subject_id' => $request->subject_id,
            ])->first();

            if ($curriculumSubject && $curriculumSubject->sessions > 0) {
                $recordedSessionsQuery = \App\Models\Educational\Teacher\TeacherAttendance::where([
                    'subject_id' => $request->subject_id,
                    'major_degree_level_id' => $curriculum->major_degree_level_id,
                    'academic_year_id' => $curriculum->academic_year_id,
                    'semester_id' => $curriculum->semester_id,
                    'shift_id' => $curriculum->shift_id,
                    'generation_id' => $curriculum->generation_id,
                    'year_level' => $curriculum->year_level,
                ]);

                $recordedCount = $recordedSessionsQuery->count();
                $recordedSessionNumbers = $recordedSessionsQuery->pluck('session')->toArray();
                $allSessionNumbers = range(1, $curriculumSubject->sessions);
                $missingSessionNumbers = array_values(array_diff($allSessionNumbers, $recordedSessionNumbers));

                $sessionProgress = [
                    'total' => $curriculumSubject->sessions,
                    'recorded' => $recordedCount,
                    'remaining' => max(0, $curriculumSubject->sessions - $recordedCount),
                    'missing_sessions' => $missingSessionNumbers,
                    'is_complete' => $recordedCount >= $curriculumSubject->sessions
                ];

                // Merge missing sessions as placeholders into the attendance list
                $missingPlaceholders = collect($missingSessionNumbers)->map(function($num) use ($request) {
                    return [
                        'id' => 'missing-' . $num,
                        'session' => $num,
                        'is_missing' => true,
                        'subject' => \App\Models\Educational\Structure\Subject::find($request->subject_id),
                        'attendance_date' => null,
                        'lesson_content' => 'This session has not been recorded yet.',
                    ];
                });

                $attendances = collect($attendances)->concat($missingPlaceholders)->sortBy('session')->values();
            }
        }

        return Inertia::render('students/Leader/LeaderTeacherAttendance', [
            'curriculum' => $curriculum,
            'leadershipPositions' => CurriculumLeader::where('student_id', $student->id)->where('is_active', true)->with(['curriculum.academicYear', 'curriculum.semester'])->get(),
            'attendances' => $attendances,
            'subjects' => $curriculum->subjects,
            'teachers' => \App\Models\Educational\Teacher\Teacher::with('userInformation')->get(),
            'sessionProgress' => $sessionProgress,
            'filters' => array_merge($request->all(), ['month' => $monthStr, 'curriculum_id' => $targetCurriculumId])
        ]);
    }

    public function storeTeacherAttendance(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $leadership = CurriculumLeader::where('student_id', $user->student->id)->where('is_active', true)->firstOrFail();
        $curriculum = $leadership->curriculum;

        $validated = $request->validate([
            'teacher_id'      => 'required|exists:teachers,id',
            'subject_id'      => 'required|exists:subjects,id',
            'session'         => 'required|integer',
            'attendance_date' => 'required|date',
            'start_time'      => 'required',
            'end_time'        => 'required',
            'lesson_content'  => 'required|string',
            'teaching_type'   => 'required|in:in-class,online',
        ]);

        // Auto-fill curriculum context
        $validated['major_degree_level_id'] = $curriculum->major_degree_level_id;
        $validated['academic_year_id']      = $curriculum->academic_year_id;
        $validated['semester_id']           = $curriculum->semester_id;
        $validated['shift_id']              = $curriculum->shift_id;
        $validated['year_level']            = $curriculum->year_level;
        $validated['generation_id']         = $curriculum->generation_id;

        $start = \Carbon\Carbon::parse($request->start_time);
        $end = \Carbon\Carbon::parse($request->end_time);
        $validated['duration_minutes'] = $start->diffInMinutes($end);

        \App\Models\Educational\Teacher\TeacherAttendance::create($validated);

        return back()->with('success', 'Teacher attendance recorded successfully.');
    }

    public function studentAttendance(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $student = $user->student;

        // Get all active leadership positions
        $positions = CurriculumLeader::where('student_id', $student->id)
            ->where('is_active', true)
            ->pluck('curriculum_id');

        $targetCurriculumId = $request->curriculum_id ?: $positions->first();

        $leadership = CurriculumLeader::where('student_id', $student->id)
            ->where('curriculum_id', $targetCurriculumId)
            ->where('is_active', true)
            ->with(['curriculum.academicYear', 'curriculum.subjects'])
            ->firstOrFail();

        $curriculum = $leadership->curriculum;
        $monthStr = $request->input('month', now()->format('Y-m'));
        $year = substr($monthStr, 0, 4);
        $monthNum = substr($monthStr, 5, 2);

        $students = \App\Models\Educational\Student\Student::whereHas('enrollments', function ($q) use ($curriculum) {
                $q->where('curriculum_id', $curriculum->id);
            })
            ->with([
                'userInformation',
                'attendances' => function ($q) use ($year, $monthNum, $request) {
                    $q->whereYear('attendance_date', $year)
                        ->whereMonth('attendance_date', $monthNum)
                        ->when($request->subject_id, fn($sq) => $sq->where('subject_id', $request->subject_id));
                }
            ])
            ->get();

        $sessionProgress = null;
        if ($request->filled('subject_id')) {
            $curriculumSubject = \App\Models\Educational\Curriculum\CurriculumSubject::where([
                'curriculum_id' => $curriculum->id,
                'subject_id' => $request->subject_id,
            ])->first();

            if ($curriculumSubject && $curriculumSubject->sessions > 0) {
                // Find sessions that have at least one student attendance record
                $recordedSessions = \App\Models\Educational\Student\StudentAttendance::where('subject_id', $request->subject_id)
                    ->whereHas('enrollment', function($q) use ($curriculum) {
                        $q->where('curriculum_id', $curriculum->id);
                    })
                    ->distinct()
                    ->pluck('session')
                    ->toArray();

                $allSessions = range(1, $curriculumSubject->sessions);
                $missingSessions = array_values(array_diff($allSessions, $recordedSessions));

                $sessionProgress = [
                    'total' => $curriculumSubject->sessions,
                    'recorded' => count($recordedSessions),
                    'missing_sessions' => $missingSessions
                ];
            }
        }

        return Inertia::render('students/Leader/LeaderStudentAttendance', [
            'curriculum' => $curriculum,
            'leadershipPositions' => CurriculumLeader::where('student_id', $student->id)->where('is_active', true)->with(['curriculum.academicYear', 'curriculum.semester'])->get(),
            'students' => $students,
            'subjects' => $curriculum->subjects,
            'sessionProgress' => $sessionProgress,
            'filters' => array_merge($request->all(), ['month' => $monthStr, 'curriculum_id' => $targetCurriculumId])
        ]);
    }

    public function students(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $student = $user->student;

        // Get all active leadership positions
        $positions = CurriculumLeader::where('student_id', $student->id)
            ->where('is_active', true)
            ->pluck('curriculum_id');

        $targetCurriculumId = $request->curriculum_id ?: $positions->first();

        $leadership = CurriculumLeader::where('student_id', $student->id)
            ->where('curriculum_id', $targetCurriculumId)
            ->where('is_active', true)
            ->with(['curriculum'])
            ->firstOrFail();

        $curriculum = $leadership->curriculum;

        $students = \App\Models\Educational\Student\Student::whereHas('enrollments', function ($q) use ($curriculum) {
                $q->where('curriculum_id', $curriculum->id);
            })
            ->with(['userInformation'])
            ->when($request->search, function ($q, $search) {
                $q->where(fn($sub) =>
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhereHas('userInformation', fn($uq) =>
                            $uq->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('latin_first_name', 'like', "%{$search}%")
                                ->orWhere('latin_last_name', 'like', "%{$search}%")
                        )
                );
            })
            ->orderBy('code')
            ->get();

        return Inertia::render('students/Leader/LeaderStudentList', [
            'curriculum' => $curriculum,
            'leadershipPositions' => CurriculumLeader::where('student_id', $student->id)->where('is_active', true)->with(['curriculum.academicYear', 'curriculum.semester'])->get(),
            'students' => $students,
            'filters' => array_merge($request->only(['search']), ['curriculum_id' => $targetCurriculumId])
        ]);
    }
}
