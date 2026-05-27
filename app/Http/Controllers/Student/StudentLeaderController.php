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
