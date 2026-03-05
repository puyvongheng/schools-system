<?php

namespace App\Http\Controllers\Educational\Student;
use App\Http\Controllers\Controller;
use App\Models\Educational\{StudentAttendance,Student,Subject,AcademicYear,Major,Semester};
use App\Models\Educational\Timetable\StudyShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StudentAttendanceController extends Controller
{
    public function index(Request $request)
    {
        // 1. Optimized Data Loading
        $academicYears = AcademicYear::select('id', 'name')->latest()->get();
        $majors = \App\Models\Educational\MajorDegreeLevel::with(['major:id,name', 'degreeLevel:id,name'])
            ->get()
            ->map(function ($mdl) {
                return [
                    'id' => $mdl->id,
                    'name' => ($mdl->major->name ?? '') . ' (' . ($mdl->degreeLevel->name ?? '') . ')',
                ];
            });
        $shifts = StudyShift::select('id', 'name')->get();

        $filters = $request->all();
        if (empty($filters['month'])) {
            $filters['month'] = now()->format('Y-m');
            $request->merge(['month' => $filters['month']]);
        }

        $monthStr = $filters['month'];
        $year = substr($monthStr, 0, 4);
        $monthNum = substr($monthStr, 5, 2);

        // 2. Load students based on classroom filters
        $students = [];
        if ($request->academic_year_id && $request->major_degree_level_id) {
            $students = Student::whereHas('enrollments.curriculum', function ($q) use ($request) {
                    $q->where('academic_year_id', $request->academic_year_id)
                      ->where('major_degree_level_id', $request->major_degree_level_id)
                      ->when($request->shift_id,   fn($sq) => $sq->where('shift_id',   $request->shift_id))
                      ->when($request->year_level, fn($sq) => $sq->where('year_level', $request->year_level));
                })
                ->with([
                    'userInformation:id,first_name,last_name',
                    'enrollments.curriculum' => function ($q) use ($request) {
                        $q->where('academic_year_id', $request->academic_year_id)
                          ->where('major_degree_level_id', $request->major_degree_level_id)
                          ->when($request->shift_id,   fn($sq) => $sq->where('shift_id',   $request->shift_id))
                          ->when($request->year_level, fn($sq) => $sq->where('year_level', $request->year_level));
                    },
                    'attendances' => function ($q) use ($request, $year, $monthNum) {
                        $q->whereYear('attendance_date', $year)
                          ->whereMonth('attendance_date', $monthNum)
                          ->when($request->subject_id, fn($sq) => $sq->where('subject_id', $request->subject_id));
                    },
                ])
                ->orderBy('code')
                ->get();
        }

        // 3. Dependent Data
        $semesters = $request->academic_year_id
            ? Semester::where('academic_year_id', $request->academic_year_id)->select('id', 'name')->get()
            : [];

        $subjects = $request->major_degree_level_id
            ? Subject::where('major_id', \App\Models\Educational\MajorDegreeLevel::find($request->major_degree_level_id)?->major_id)->select('id', 'name')->get()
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

    public function pdf(Request $request)
    {
        $data = $this->prepareAttendanceData($request);
        $html = view('Educational.pdf.attendance', $data)->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_top' => 15,
            'margin_bottom' => 15,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,


            'autoArabic' => true,
            'useSubstitutions' => false,

            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => [
                    'R' => 'KhmerOSbattambang.ttf',
                    'useOTL' => 0xFF,
                ],
                'Kantumruy_Pro' => [
                    'R' => 'Kantumruy_Pro/static/KantumruyPro-Regular.ttf',
                    'useOTL' => 0xFF,
                ],
                'muol' => [
                    'R' => 'KHMMOOL.TTF',
                    'useOTL' => 0xFF,
                ],
                'siemreap' => [
                    'R' => 'KhmerOSsiemreap.ttf',
                    'useOTL' => 0xFF,
                ],
                'tacteng' => [
                    'R' => 'TACTENG.TTF',
                ],
            ],



        ]);

        $mpdf->WriteHTML($html);
        return $mpdf->Output('attendance_report.pdf', 'I');
    }

    public function excle(Request $request)
    {
        $data = $this->prepareAttendanceData($request);
        $html = view('Educational.pdf.attendance', $data)->render();

        $filename = 'attendance_' . now()->format('Ymd_His') . '.xls';
        return response("\xEF\xBB\xBF" . $html)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', "attachment; filename=\"$filename\"")
            ->header('Cache-Control', 'max-age=0');
    }

    public function csv(Request $request)
    {
        $data = $this->prepareAttendanceData($request);
        $filename = 'attendance_' . now()->format('Ymd_His') . '.csv';

        return response()->stream(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Student Name', 'Code', 'Month', 'Presents', 'Absents', 'Leaves']);

            foreach ($data['students'] as $s) {
                $presents = $s->attendances->where('status', 'present')->count();
                $absents = $s->attendances->where('status', 'absent')->count();
                $leaves = $s->attendances->where('status', 'permission')->count();

                fputcsv($handle, [
                    $s->userInformation->full_name ?? ($s->userInformation->first_name . ' ' . $s->userInformation->last_name),
                    $s->code,
                    $data['filters']['month'],
                    $presents,
                    $absents,
                    $leaves
                ]);
            }
            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ]);
    }

    private function prepareAttendanceData(Request $request)
    {
        $monthStr = $request->input('month', now()->format('Y-m'));
        $year = substr($monthStr, 0, 4);
        $monthNum = substr($monthStr, 5, 2);

        $students = Student::whereHas('enrollments.curriculum', function ($q) use ($request) {
                $q->where('academic_year_id', $request->academic_year_id)
                  ->where('major_degree_level_id', $request->major_degree_level_id)
                  ->when($request->shift_id,   fn($sq) => $sq->where('shift_id',   $request->shift_id))
                  ->when($request->year_level, fn($sq) => $sq->where('year_level', $request->year_level));
            })
            ->with([
                'userInformation',
                'attendances' => function ($q) use ($request, $year, $monthNum) {
                    $q->whereYear('attendance_date', $year)
                      ->whereMonth('attendance_date', $monthNum)
                      ->when($request->subject_id, fn($sq) => $sq->where('subject_id', $request->subject_id));
                },
            ])
            ->orderBy('code')
            ->get();

        return [
            'students'      => $students,
            'filters'       => $request->all(),
            'major'         => \App\Models\Educational\MajorDegreeLevel::find($request->major_degree_level_id)?->major,
            'academicYear'  => AcademicYear::find($request->academic_year_id),
            'subject'       => Subject::find($request->subject_id),
            'monthName'     => \Carbon\Carbon::createFromFormat('Y-m', $monthStr)->format('F Y'),
            'exportedBy'    => auth()->user()->name ?? auth()->user()->email,
            'date'          => now()->format('d/m/Y'),
        ];
    }


    public function store(Request $request)
    {
        $request->validate([
            'month'                             => 'required|date_format:Y-m',
            'subject_id'                        => 'required|exists:subjects,id',
            'attendances'                       => 'required|array',
            'attendances.*.student_enrollment_id' => 'required|exists:student_enrollments,id',
            'attendances.*.days'                => 'required|array',
        ]);

        DB::transaction(function () use ($request) {
            foreach ($request->attendances as $att) {
                foreach ($att['days'] as $date => $status) {
                    if (empty($status) || $status === 'none') {
                        StudentAttendance::where([
                            'student_enrollment_id' => $att['student_enrollment_id'],
                            'subject_id'            => $request->subject_id,
                            'attendance_date'       => $date,
                        ])->delete();
                    } else {
                        StudentAttendance::updateOrCreate(
                            [
                                'student_enrollment_id' => $att['student_enrollment_id'],
                                'subject_id'            => $request->subject_id,
                                'attendance_date'       => $date,
                            ],
                            [
                                'status'  => $status,
                                'remarks' => null, // Not tracking remarks in grid for now
                            ]
                        );
                    }
                }
            }
        });

        return back()->with('success', 'Attendance recorded successfully.');
    }
}
