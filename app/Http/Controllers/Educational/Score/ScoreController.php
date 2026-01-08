<?php

namespace App\Http\Controllers\Educational\Score;

use App\Http\Controllers\Controller;
use App\Models\Educational\Score\Score;
use App\Models\Educational\Student;
use App\Models\Educational\Score\ScoreType;
use App\Models\Educational\Major;
use App\Models\Educational\Subject;
use App\Models\Educational\Score\Exam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

// 🟢 NEW MODELS
use App\Models\Educational\AcademicYear;
use App\Models\Educational\Semester; // Assuming you have this
use App\Models\Educational\Term;     // Assuming you have this

class ScoreController extends Controller
{
    
    public function index(Request $request)
    {
        // 1. Get Filters
        $filters = $request->only([
            'academic_year_id',
            'semester_id',
            'term_id',
            'major_id',
            'exam_id',
            'subject_id',
            'search'
        ]);

        // 2. Load Dropdown Data
        $academicYears = AcademicYear::orderBy('name', 'desc')->get();
        $semesters     = Semester::all();
        $terms         = Term::all();
        $majors        = Major::select('id', 'name')->get();

        // $exams         = Exam::select('id', 'name')->get();

        $subjects      = Subject::select('id', 'name')->get();

        $scoreTypes    = ScoreType::orderBy('id')->get();

        $exams = Exam::query()
            ->when($request->major_id, fn($q) => $q->where('major_id', $request->major_id))
            ->when($request->subject_id, fn($q) => $q->where('subject_id', $request->subject_id))
            ->select('id', 'name')
            ->get();


        // 3. Return early if critical filters are missing
        if (!$request->major_id || !$request->academic_year_id) {
            return inertia('Educational/Score/Index', [
                'students'      => [],
                'academicYears' => $academicYears,
                'semesters'     => $semesters,
                'terms'         => $terms,
                'scoreTypes'    => $scoreTypes,
                'majors'        => $majors,
                'exams'         => $exams,
                'subjects'      => $subjects,
                'filters'       => $filters,
            ]);
        }

        // =========================================================
        // 🟢 FIX: Join UserInformation & Enrollments
        // =========================================================

        $studentsRaw = Student::query()
            ->with('userInformation') // Eager load for display
            ->select('students.*')    // Avoid ID collision

            // Join Enrollments to filter by Year/Major
            ->join('student_enrollments', 'students.id', '=', 'student_enrollments.student_id')

            // Join UserInfo to search by Name
            ->join('user_information', 'students.user_information_id', '=', 'user_information.id')

            // 1. Filter by Academic Year
            ->where('student_enrollments.academic_year_id', $request->academic_year_id)

            // 2. Filter by Major
            ->where('student_enrollments.major_id', $request->major_id)

            // 3. Search Logic (Updated for UserInformation model)
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($sub) use ($request) {
                    $sub->where('students.code', 'like', '%' . $request->search . '%')
                        ->orWhere('user_information.latin_first_name', 'like', '%' . $request->search . '%')
                        ->orWhere('user_information.latin_last_name', 'like', '%' . $request->search . '%')
                        // Optional: Search by full string concatenation
                        ->orWhere(DB::raw("CONCAT(user_information.latin_last_name, ' ', user_information.latin_first_name)"), 'like', '%' . $request->search . '%');
                });
            })
            ->distinct()
            ->get();

        // 4. Fetch Scores
        $studentIds = $studentsRaw->pluck('id');

        $scores = Score::whereIn('student_id', $studentIds)
            ->when($request->exam_id, fn($q) => $q->where('exam_id', $request->exam_id))
            ->when($request->subject_id, fn($q) => $q->where('subject_id', $request->subject_id))
            ->get()
            ->groupBy('student_id');

        // 5. Map Data
        $students = $studentsRaw->map(function ($student) use ($scores, $scoreTypes) {
            $studentScores = $scores->get($student->id, collect());

            // 🟢 Handle User Information safely
            $info = $student->userInformation;
            $fullName = $info
                ? ($info->latin_last_name . ' ' . $info->latin_first_name)
                : 'N/A';

            $row = [
                'student_id' => $student->id,
                'code'       => $student->code, // Updated from student_id_card
                'name'       => $fullName,      // Updated to use relations
                'gender'     => $info->gender ?? '-',
                'avatar'     => $info->avatar ?? null,
            ];

            $totalScore = 0;



            foreach ($scoreTypes as $type) {
                $record = $studentScores->firstWhere('score_type_id', $type->id);
                $row["type_{$type->id}"] = [
                    'score_id' => $record?->id,
                    'value'    => $record ? (float)$record->score : null
                ];
                $totalScore += ($record ? (float)$record->score : 0);
            }

            $row['total'] = $totalScore;
            return $row;
        });

        // 6. Ranking by total score ONLY
        $sorted = $students->sortByDesc('total')->values();
        $ranked = [];
        foreach ($sorted as $index => $stu) {
            $ranked[$stu['student_id']] = $index + 1;
        }
        // 7. Attach rank back to original list (no sorting)
        $students = $students->map(function ($s) use ($ranked) {
            $s['rank'] = $ranked[$s['student_id']] ?? null;
            return $s;
        });

        

        return inertia('Educational/Score/Index', [
            'students'      => $students,
            'academicYears' => $academicYears,
            'semesters'     => $semesters,
            'terms'         => $terms,
            'scoreTypes'    => $scoreTypes,
            'majors'        => $majors,
            'exams'         => $exams,
            'subjects'      => $subjects,
            'filters'       => $filters,
        ]);
    }








    /**
     * Filter students based on request inputs
     */
    private function filterStudents(Request $request)
    {
        return Student::query()
            ->with('userInformation') // always eager load user info
            ->when($request->filled('major_id'), function ($q) use ($request) {
                $q->whereHas('registers.studentEnrollment', function ($q2) use ($request) {
                    $q2->where('major_id', $request->major_id);
                });
            })
            ->when($request->filled('academic_year_id'), function ($q) use ($request) {
                $q->whereHas('registers.studentEnrollment', function ($q2) use ($request) {
                    $q2->where('academic_year_id', $request->academic_year_id);
                });
            })
            ->when($request->filled('year_level'), function ($q) use ($request) {
                $q->whereHas('latestEnrollment', function ($q2) use ($request) {
                    $q2->where('year_level', $request->year_level);
                });
            })
            ->distinct();
    }




    // Add this method to ScoreController class
    public function getScoreSheetJson(Request $request)
    {


        if (!$request->major_id || !$request->academic_year_id || !$request->exam_id || !$request->subject_id) {
            return response()->json(['error' => 'Missing required filters'], 400);
        }
        // 2. Fetch Score Types (Columns)
        $scoreTypes = ScoreType::orderBy('id')->get();

        $studentsRaw = $this->filterStudents($request)->get();


        // 4. Fetch Existing Scores
        $studentIds = $studentsRaw->pluck('id');

        $examIds = Exam::where('major_id', $request->major_id)
            ->pluck('id');
        // ទាញយកពិន្ទុក
        $scores = Score::whereIn('student_id', $studentIds)
            ->where('exam_id', $examIds)
            ->where('subject_id', $request->subject_id)
            ->get()
            ->groupBy('student_id');




        // 5. Map Data
        $students = $studentsRaw->map(function ($student) use ($scores, $scoreTypes) {

            
            $studentScores = $scores->get($student->id, collect());

            $info = $student->userInformation;
            
            $row = [
                'student_id' => $student->id,
                'code'       => $student->code,
                'name'       => $info ? ($info->latin_last_name . ' ' . $info->latin_first_name) : 'N/A',
                'avatar'     => $info->avatar ?? null,
            ];

            $totalScore = 0;


            foreach ($scoreTypes as $type) {
                $record = $studentScores->firstWhere('score_type_id', $type->id);
                $val = $record ? (float)$record->score : 0; // Default to 0 for calculation ease

                $row["type_{$type->id}"] = [
                    'value' => $record ? (float)$record->score : null // Null for input placeholder
                ];
                $totalScore += $val;
            }


            $row['total'] = $totalScore;
            return $row;
        });



        $sorted = $students->sortByDesc('total')->values();



        $ranked = [];
        foreach ($sorted as $index => $stu) {
            $ranked[$stu['student_id']] = $index + 1;
        }


        $students = $students->map(function ($s) use ($ranked) {
            $s['rank'] = $ranked[$s['student_id']] ?? '-';
            return $s;
        });


        // 7. Summary Info
        $major = Major::find($request->major_id);
        $academicYear = AcademicYear::find($request->academic_year_id);
        $subject = Subject::find($request->subject_id);
        $exam = Exam::find($request->exam_id);

        $summary = [
            'major_name' => $major ? $major->name : null,
            'academic_year_name' => $academicYear ? $academicYear->name : null,
            'subject_name' => $subject ? $subject->name : null,
            'exam_name' => $exam ? $exam->name : null,
            'total_students' => $students->count(),
        ];



        return response()->json([
            'students' => $students,
            'scoreTypes' => $scoreTypes,
            'summary' => $summary,

        ]);
    }









    public function sheet(Request $request)
    {
        // Guard
        if (
            !$request->academic_year_id ||
            !$request->major_id ||
            !$request->exam_id ||
            !$request->subject_id
        ) {
            return back()->withErrors('Missing required filters');
        }

        $majorId = $request->input('major_id');
        $schoolId = $request->input('school_id');

        // 2. Build Query
        $exam = Exam::where('id', $request->exam_id)
            ->when($majorId, fn($q) => $q->where('major_id', $majorId))
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->first();

        if (!$exam) {
            return back()->withErrors('Exam មិនត្រឹមត្រូវ ឬមិនស្ថិតក្នុង Major/School នេះ ❌');
        }


        // Fetch score types
        $scoreTypes = ScoreType::orderBy('id')->get();

        // Fetch students (reuse existing private function)
        $studentsRaw = $this->filterStudents($request)->get();

        $studentIds = $studentsRaw->pluck('id');

        // Fetch scores
        $scores = Score::whereIn('student_id', $studentIds)
            ->where('exam_id', $exam->id)   // ✅ FIX HERE
            ->where('subject_id', $request->subject_id)
            ->get()
            ->groupBy('student_id');



        // Map students
        $students = $studentsRaw->map(function ($student) use ($scores, $scoreTypes) {
            $info = $student->userInformation;
            $studentScores = $scores->get($student->id, collect());

            $row = [
                'student_id' => $student->id,
                'code'       => $student->code,
                'name'       => $info
                    ? ($info->latin_last_name . ' ' . $info->latin_first_name)
                    : 'N/A',
                'avatar'     => $info->avatar ?? null,
            ];

            $total = 0;

            foreach ($scoreTypes as $type) {
                $record = $studentScores->firstWhere('score_type_id', $type->id);

                // ✅ KEY CHANGE HERE
                $value = $record ? (float) $record->score : 0;

                $row["type_{$type->id}"] = [
                    'value' => $value,
                ];

                $total += $value;
            }

            $row['total'] = $total;
            return $row;
        });


        // Ranking
        $sorted = $students->sortByDesc('total')->values();
        $ranked = [];
        foreach ($sorted as $i => $s) {
            $ranked[$s['student_id']] = $i + 1;
        }

        $students = $students->map(function ($s) use ($ranked) {
            $s['rank'] = $ranked[$s['student_id']] ?? '-';
            return $s;
        });

        // Summary
        $summary = [
            'major_name' => optional(Major::find($request->major_id))->name,
            'academic_year_name' => optional(AcademicYear::find($request->academic_year_id))->name,
            'subject_name' => optional(Subject::find($request->subject_id))->name,
            'exam_name' => optional(Exam::find($request->exam_id))->name,
            'total_students' => $students->count(),
        ];

        // ✅ RETURN INERTIA (NOT JSON)
        return inertia('Educational/Score/Sheet', [
            'students'   => $students,
            'scoreTypes' => $scoreTypes,
            'summary'    => $summary,
            'filters'    => $request->only([
                'academic_year_id',
                'semester_id',
                'term_id',
                'major_id',
                'subject_id',
                'exam_id',
            ]),
        ]);
    }






    public function upsert(Request $request)
    {
        // Validation
        $request->validate([
            'student_id'    => 'required|exists:students,id',
            'score_type_id' => 'required|exists:score_types,id',
            'score'         => 'nullable|numeric|min:0|max:100',
            'exam_id'       => 'required|exists:exams,id',
            'subject_id'    => 'required|exists:subjects,id',
        ]);

        try {
            DB::beginTransaction();

            $score = Score::updateOrCreate(
                [
                    // Search Conditions
                    'student_id'    => $request->student_id,
                    'score_type_id' => $request->score_type_id,
                    'exam_id'       => $request->exam_id,
                    'subject_id'    => $request->subject_id,
                ],
                [
                    // Update/Insert Values
                    'score'         => $request->score ?? 0,
                    'teacher_id'    => Auth::user()->teacher_id ?? null, // Assuming User links to Teacher
                    'user_id'       => Auth::id(), // ✅ Updated to match your Score Model
                ]
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'score_id' => $score->id,
                'value' => $score->score
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
