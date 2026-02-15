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
        $shifts = StudyShift::all();
        
        $filters = $request->only([
            'academic_year_id',
            'semester_id',
            'major_id',
            'subject_id',
            'shift_id',
            'date'
        ]);

        if (!$request->date) {
            $filters['date'] = now()->format('Y-m-d');
        }

        $students = [];
        if ($request->academic_year_id && $request->major_id && $request->subject_id && $request->semester_id) {
            $students = Student::whereHas('enrollments', function ($q) use ($request) {
                $q->where('academic_year_id', $request->academic_year_id)
                  ->where('major_id', $request->major_id)
                  ->when($request->shift_id, fn($sq) => $sq->where('shift_id', $request->shift_id));
            })
            ->with(['userInformation', 'attendances' => function ($q) use ($request, $filters) {
                $q->where('subject_id', $request->subject_id)
                  ->where('attendance_date', $filters['date']);
            }])
            ->get();
        }

        $semesters = $request->academic_year_id 
            ? Semester::where('academic_year_id', $request->academic_year_id)->get()
            : [];
            
        $subjects = $request->major_id
            ? Subject::where('major_id', $request->major_id)->get()
            : [];

        return Inertia::render('Educational/Attendance/Index', [
            'students' => $students,
            'academicYears' => $academicYears,
            'semesters' => $semesters,
            'majors' => $majors,
            'subjects' => $subjects,
            'shifts' => $shifts,
            'filters' => $filters,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'subject_id' => 'required|exists:subjects,id',
            'attendances' => 'required|array',
            'attendances.*.student_id' => 'required|exists:students,id',
            'attendances.*.status' => 'required|in:present,absent,late,excused',
            'attendances.*.remarks' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request) {
            foreach ($request->attendances as $att) {
                StudentAttendance::updateOrCreate(
                    [
                        'student_id' => $att['student_id'],
                        'subject_id' => $request->subject_id,
                        'attendance_date' => $request->date,
                    ],
                    [
                        'status' => $att['status'],
                        'remarks' => $att['remarks'],
                    ]
                );
            }
        });

        return back()->with('success', 'Attendance recorded successfully.');
    }
}
