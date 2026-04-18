<?php

namespace App\Http\Controllers\Educational\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Educational\Teacher\TeacherAttendance;
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Structure\{Subject, Major};
use App\Models\Educational\Calendar\{AcademicYear, Semester};
use Illuminate\Http\Request;
use Inertia\Inertia;
use Mpdf\Mpdf;
use Carbon\Carbon;

class TeacherAttendanceController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->all();
        if (empty($filters['month'])) {
            $filters['month'] = now()->format('Y-m');
            $request->merge(['month' => $filters['month']]);
        }

        $query = TeacherAttendance::with(['teacher.userInformation', 'subject', 'majorDegreeLevel.major', 'semester', 'generation', 'academicYear', 'shift']);

        $date = Carbon::parse($filters['month']);
        $query->whereMonth('attendance_date', $date->month)
            ->whereYear('attendance_date', $date->year);

        if ($request->teacher_id) {
            $query->where('teacher_id', $request->teacher_id);
        }

        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->semester_id) {
            $query->where('semester_id', $request->semester_id);
        }

        if ($request->major_degree_level_id) {
            $query->where('major_degree_level_id', $request->major_degree_level_id);
        }

        if ($request->shift_id) {
            $query->where('shift_id', $request->shift_id);
        }

        if ($request->generation_id) {
            $query->where('generation_id', $request->generation_id);
        }

        if ($request->subject_id) {
            $query->where('subject_id', $request->subject_id);
        }

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('lesson_content', 'like', "%{$search}%")
                    ->orWhereHas('teacher.userInformation', function ($sq) use ($search) {
                        $sq->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('latin_first_name', 'like', "%{$search}%")
                            ->orWhere('latin_last_name', 'like', "%{$search}%");
                    });
            });
        }
        $attendances = $query->orderBy('attendance_date', 'asc')->get();

        $sessionProgress = null;
        if ($request->academic_year_id && $request->major_degree_level_id && $request->subject_id) {
            $curriculum = \App\Models\Educational\Curriculum\Curriculum::where([
                'academic_year_id' => $request->academic_year_id,
                'major_degree_level_id' => $request->major_degree_level_id,
                'semester_id' => $request->semester_id,
                'shift_id' => $request->shift_id,
                'year_level' => $request->year_level,
                'generation_id' => $request->generation_id,
            ])->first();

            if ($curriculum) {
                $curriculumSubject = \App\Models\Educational\Curriculum\CurriculumSubject::where([
                    'curriculum_id' => $curriculum->id,
                    'subject_id' => $request->subject_id,
                ])->first();

                if ($curriculumSubject && $curriculumSubject->sessions > 0) {
                    $recordedSessions = TeacherAttendance::where([
                        'subject_id' => $request->subject_id,
                        'major_degree_level_id' => $request->major_degree_level_id,
                        'academic_year_id' => $request->academic_year_id,
                        'semester_id' => $request->semester_id,
                        'shift_id' => $request->shift_id,
                    ])->count();

                    $sessionProgress = [
                        'total' => $curriculumSubject->sessions,
                        'recorded' => $recordedSessions,
                        'remaining' => max(0, $curriculumSubject->sessions - $recordedSessions),
                        'is_complete' => $recordedSessions >= $curriculumSubject->sessions
                    ];
                }
            }
        }

        $semesters = $request->academic_year_id
            ? Semester::where('academic_year_id', $request->academic_year_id)->orderBy('name')->get()
            : collect();

        $subjects = Subject::query()
            ->when($request->teacher_id, function($q, $v) {
                $q->whereHas('teachers', fn($sq) => $sq->where('teachers.id', $v));
            })
            ->get();

        return Inertia::render('Educational/Teacher/Attendance/Index', [
            'attendances' => $attendances,
            'teachers'    => Teacher::with('userInformation')->get(),
            'subjects'    => $subjects,
            'majors'      => \App\Models\Educational\Structure\MajorDegreeLevel::with(['major', 'degreeLevel'])->get(),
            'semesters'   => $semesters,
            'academicYears' => AcademicYear::orderBy('name', 'desc')->get(['id', 'name', 'generations']),
            'generations' => AcademicYear::orderBy('name', 'desc')->get(['id', 'name', 'generations']),
            'shifts'      => \App\Models\Educational\Timetable\StudyShift::all(),
            'sessionProgress' => $sessionProgress,
            'filters'     => [
                'teacher_id'           => $request->teacher_id ? (int)$request->teacher_id : null,
                'academic_year_id'     => $request->academic_year_id ? (int)$request->academic_year_id : null,
                'semester_id'          => $request->semester_id ? (int)$request->semester_id : null,
                'major_degree_level_id'=> $request->major_degree_level_id ? (int)$request->major_degree_level_id : null,
                'shift_id'             => $request->shift_id ? (int)$request->shift_id : null,
                'generation_id'        => $request->generation_id ? (int)$request->generation_id : null,
                'subject_id'           => $request->subject_id ? (int)$request->subject_id : null,
                'year_level'           => $request->year_level ? (int)$request->year_level : null,
                'month'                => $filters['month'],
                'search'               => $request->search ?? '',
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'teacher_id'      => 'required|exists:teachers,id',
            'subject_id'      => 'required|exists:subjects,id',
            'attendance_date' => 'required|date',
            'start_time'      => 'required',
            'end_time'        => 'required',
            'lesson_content'  => 'required|string',
            'teaching_type'   => 'required|in:in-class,online',
            'major_degree_level_id' => 'nullable|exists:major_degree_levels,id',
            'semester_id'     => 'nullable|exists:semesters,id',
            'shift_id'        => 'nullable|exists:study_shifts,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'year_level'      => 'nullable|integer',
            'generation_id'   => 'nullable|exists:academic_years,id',
        ]);

        $start = Carbon::parse($request->start_time);
        $end = Carbon::parse($request->end_time);
        $validated['duration_minutes'] = $start->diffInMinutes($end);

        TeacherAttendance::create($validated);

        return back()->with('success', 'Teacher attendance recorded successfully.');
    }
    public function update(Request $request, TeacherAttendance $attendance)
    {
        $validated = $request->validate([
            'teacher_id'      => 'required|exists:teachers,id',
            'subject_id'      => 'required|exists:subjects,id',
            'attendance_date' => 'required|date',
            'start_time'      => 'required',
            'end_time'        => 'required',
            'lesson_content'  => 'required|string',
            'teaching_type'   => 'required|in:in-class,online',
            'major_degree_level_id' => 'nullable|exists:major_degree_levels,id',
            'semester_id'     => 'nullable|exists:semesters,id',
            'shift_id'        => 'nullable|exists:study_shifts,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'year_level'      => 'nullable|integer',
            'generation_id'   => 'nullable|exists:academic_years,id',
        ]);

        $start = Carbon::parse($request->start_time);
        $end = Carbon::parse($request->end_time);
        $validated['duration_minutes'] = $start->diffInMinutes($end);

        $attendance->update($validated);

        return back()->with('success', 'Teacher attendance updated successfully.');
    }

    public function destroy(TeacherAttendance $attendance)
    {
        $attendance->delete();
        return back()->with('success', 'Teacher attendance deleted successfully.');
    }

    public function pdf(Request $request)
    {
        $teacherId = $request->teacher_id;
        $month = $request->month ?? now()->format('Y-m');
        $date = Carbon::parse($month);

        $teacher = Teacher::with('userInformation')->findOrFail($teacherId);
        
        $query = TeacherAttendance::with(['subject', 'majorDegreeLevel.major', 'semester', 'generation', 'academicYear', 'shift'])
            ->where('teacher_id', $teacherId)
            ->whereMonth('attendance_date', $date->month)
            ->whereYear('attendance_date', $date->year);

        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }
        if ($request->semester_id) {
            $query->where('semester_id', $request->semester_id);
        }
        if ($request->major_degree_level_id) {
            $query->where('major_degree_level_id', $request->major_degree_level_id);
        }
        if ($request->shift_id) {
            $query->where('shift_id', $request->shift_id);
        }
        if ($request->generation_id) {
            $query->where('generation_id', $request->generation_id);
        }

        $attendances = $query->orderBy('attendance_date', 'asc')->get();

        $html = view('Educational.pdf.teacher_attendance', [
            'teacher'     => $teacher,
            'attendances' => $attendances,
            'month'       => $date->format('F Y'),
            'monthKh'     => $this->getKhmerMonth($date->month),
            'yearKh'      => $this->getKhmerYear($date->year),
        ])->render();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 10,
            'margin_bottom' => 10,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'muol' => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
                'battambang' => ['R' => 'KhmerOSbattambang.ttf', 'useOTL' => 0xFF],
            ],
            'default_font' => 'battambang'
        ]);

        $mpdf->WriteHTML($html);
        return $mpdf->Output('teacher_attendance_' . $teacher->code . '.pdf', 'I');
    }

    private function getKhmerMonth($m) {
        $months = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ'];
        return $months[$m - 1];
    }

    private function getKhmerYear($y) {
        $digits = ['០', '១', '២', '៣', '៤', '៥', '៦', '៧', '៨', '៩'];
        $out = '';
        foreach(str_split((string)$y) as $d) $out .= $digits[$d];
        return $out;
    }
}
