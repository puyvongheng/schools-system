<?php

namespace App\Http\Controllers\Educational;

use App\Http\Controllers\Controller;
use App\Models\Educational\StudentAttendance;
use App\Models\Educational\Student;
use App\Models\Educational\Subject;
use App\Models\Educational\AcademicYear;
use App\Models\Educational\Major;
use App\Models\Educational\Semester;
use App\Models\Educational\StudyShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StudentAttendanceController extends Controller
{
    public function index(Request $request)
    {
        $academicYears = AcademicYear::latest()->get();
        $majors = Major::all();
        $shifts = StudyShift::select('id', 'name_kh', 'name_kh as name')->get();

        $filters = $request->only([
            'academic_year_id',
            'semester_id',
            'major_id',
            'subject_id',
            'shift_id',
            'year_level',
            'date',
        ]);

        if (!$request->date) {
            $filters['date'] = now()->format('Y-m-d');
        }

        $date = $filters['date'];

        // ─── Load students ────────────────────────────────────────────────
        // Minimum required: academic_year_id + major_id
        $students = [];

        if ($request->academic_year_id && $request->major_id) {

            $students = Student::whereHas('enrollments', function ($q) use ($request) {
                    $q->where('academic_year_id', $request->academic_year_id)
                      ->where('major_id', $request->major_id)
                      ->when($request->shift_id,   fn($sq) => $sq->where('shift_id',   $request->shift_id))
                      ->when($request->year_level, fn($sq) => $sq->where('year_level', $request->year_level));
                })
                ->with([
                    'userInformation',
                    // Load the specific enrollment(s) matching the filters so the frontend has enrollment_id
                    'enrollments' => function ($q) use ($request) {
                        $q->where('academic_year_id', $request->academic_year_id)
                          ->where('major_id', $request->major_id)
                          ->when($request->shift_id,   fn($sq) => $sq->where('shift_id',   $request->shift_id))
                          ->when($request->year_level, fn($sq) => $sq->where('year_level', $request->year_level));
                    },
                    // Scope attendance to the chosen date (and subject if given)
                    'attendances' => function ($q) use ($request, $date) {
                        $q->where('attendance_date', $date);
                        if ($request->subject_id) {
                            $q->where('subject_id', $request->subject_id);
                        }
                    },
                ])
                ->orderBy('code')
                ->get();
        }

        // ─── Semesters for selected academic year ─────────────────────────
        $semesters = $request->academic_year_id
            ? Semester::where('academic_year_id', $request->academic_year_id)->get()
            : [];

        // ─── Subjects: scoped to selected major ───────────────────────────
        $subjects = $request->major_id
            ? Subject::where('major_id', $request->major_id)->get()
            : [];

        return Inertia::render('Educational/Attendance/Index', [
            'students'      => $students,
            'academicYears' => $academicYears,
            'semesters'     => $semesters,
            'majors'        => $majors,
            'subjects'      => $subjects,
            'shifts'        => $shifts,
            'filters'       => $filters,
        ]);
    }


    public function store(Request $request)
    {
        $request->validate([
            'date'                              => 'required|date',
            'subject_id'                        => 'required|exists:subjects,id',
            'attendances'                       => 'required|array',
            'attendances.*.student_enrollment_id' => 'required|exists:student_enrollments,id',
            'attendances.*.status'              => 'required|in:present,absent,late,excused',
            'attendances.*.remarks'             => 'nullable|string',
        ]);

        DB::transaction(function () use ($request) {
            foreach ($request->attendances as $att) {
                StudentAttendance::updateOrCreate(
                    [
                        'student_enrollment_id' => $att['student_enrollment_id'],
                        'subject_id'            => $request->subject_id,
                        'attendance_date'       => $request->date,
                    ],
                    [
                        'status'  => $att['status'],
                        'remarks' => $att['remarks'] ?? null,
                    ]
                );
            }
        });

        return back()->with('success', 'Attendance recorded successfully.');
    }
}
