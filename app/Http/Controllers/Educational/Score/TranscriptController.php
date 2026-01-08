<?php

namespace App\Http\Controllers\Educational\Score;

use App\Http\Controllers\Controller;
use App\Models\Educational\AcademicYear;
use App\Models\Educational\Student;
use App\Models\Educational\Score\Score;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Educational\Major;
use App\Models\Educational\MajorDegreeLevel;
use App\Models\Educational\Semester;
use App\Models\Educational\Term;
use Mpdf\Mpdf;


class TranscriptController extends Controller
{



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
            'term_id'
        ]);

        // 2. Load Dropdowns for UI
        $majors           = Major::select('id', 'name')->get();
        $academicYears    = AcademicYear::orderBy('name', 'desc')->get();
        $majorDegreeLevels = MajorDegreeLevel::with('degreeLevel', 'major')->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->major->name . ' - ' . $item->degreeLevel->name
            ];
        });
        $semesters        = Semester::all();
        $terms            = Term::all();

        // 3. Query Students
        $query = Student::with([
            'userInformation',
            'enrollments.major',
            'enrollments.academicYear',
            'scores.subject'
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

        // --- B. FILTER: Enrollment Details (Year, Major, Degree, Semester) ---
        // We group these under one whereHas to ensure they apply to the *same* enrollment context if needed,
        // though separating them allows finding students who *ever* had that property.
        // Here we apply them generally.

        $query->whereHas('enrollments', function ($q) use ($filters) {
            if (!empty($filters['academic_year_id'])) {
                $q->where('academic_year_id', $filters['academic_year_id']);
            }
            if (!empty($filters['major_id'])) {
                $q->where('major_id', $filters['major_id']);
            }
            if (!empty($filters['major_degree_level_id'])) {
                $q->where('major_degree_level_id', $filters['major_degree_level_id']);
            }
            if (!empty($filters['semester_id'])) {
                $q->where('semester_id', $filters['semester_id']); // Assuming semester is on enrollment
            }
        });

        // --- C. FILTER: Term (Via Scores/Exams) ---
        // Since Terms are usually linked to Exams, we filter students who have taken an exam in this term.
        if (!empty($filters['term_id'])) {
            $query->whereHas('scores.exam', function ($q) use ($filters) {
                $q->where('term_id', $filters['term_id']);
            });
        }

        // Fetch Collection
        $studentsCollection = $query->get();

        // 4. Calculate GPA & Map Data
        $rankedStudents = $studentsCollection->map(function ($student) {

            // Get latest or relevant enrollment info
            $enrollment = $student->enrollments->first();
            $majorName = $enrollment?->major?->name ?? 'N/A';
            $yearName  = $enrollment?->academicYear?->name ?? '-';

            $fullName = ($student->userInformation->latin_last_name ?? '') . ' ' . ($student->userInformation->latin_first_name ?? '');

            // Calculate Cumulative GPA
            $totalPoints = 0;
            $totalCredits = 0;

            foreach ($student->scores as $score) {
                if ($score->subject && $score->score !== null) {
                    $credits = $score->subject->credit_score ?? 3;
                    $gpaPoint = $this->calculateGPAPoint($score->score);

                    $totalPoints += ($gpaPoint * $credits);
                    $totalCredits += $credits;
                }
            }

            $gpa = $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0.00;


            // ⭐ SCORE BREAKDOWN ⭐
            $scoreBreakdown = $student->scores->map(function ($sc) {
                return [
                    'subject' => $sc->subject?->name ?? '-',
                    'type'    => $sc->scoreType?->name ?? '-',
                    'score'   => $sc->score,
                    'max'     => $sc->max_score,
                ];
            })->values();


            return [
                'id' => $student->id,
                'code' => $student->code,
                'name' => $fullName,
                'gender' => $student->userInformation->gender ?? '-',
                'dob'   => $student->userInformation->dob ?? '-',
                'avatar' => $student->userInformation->avatar ?? null,
                'major' => $majorName,
                'academic_year' => $yearName,
                'gpa' => $gpa,
                'total_credits' => $totalCredits,
                'score_breakdown' => $scoreBreakdown,



            ];
        })
            ->sortByDesc('gpa') // Sort by GPA
            ->values()
            ->map(function ($item, $index) {
                $item['rank'] = $index + 1;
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
                'terms' => $terms,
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
            'term_id'
        ]);

        // 2. Query Setup
        $query = Student::with([
            'userInformation',
            'enrollments.major',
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
        $query->whereHas('enrollments', function ($q) use ($filters) {
            if (!empty($filters['academic_year_id'])) $q->where('academic_year_id', $filters['academic_year_id']);
            if (!empty($filters['major_id'])) $q->where('major_id', $filters['major_id']);
            // Only add this if the column exists in your DB
            if (!empty($filters['major_degree_level_id'])) $q->where('major_degree_level_id', $filters['major_degree_level_id']);
        });

        // C. Term Filter (Via Scores/Exam)
        if (!empty($filters['term_id'])) {
            $query->whereHas('scores.exam', function ($q) use ($filters) {
                $q->where('term_id', $filters['term_id']);
            });
        }

        // 3. Get Data
        $studentsCollection = $query->get();

        // 4. Extract Subjects for Columns
        // Use values() to ensure array keys are reset to 0,1,2... to avoid "Undefined key" issues
        $allSubjectIds = $studentsCollection->pluck('scores')->flatten()->pluck('subject_id')->unique()->values();

        if ($allSubjectIds->isEmpty()) {
            $subjects = collect([]);
        } else {
            $subjects = \App\Models\Educational\Subject::whereIn('id', $allSubjectIds)->orderBy('name')->get();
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

        $html = view('score.transcript.index', [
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



    public function show($student_id)
    {
        // 1. Fetch Student
        $student = Student::with(['userInformation', 'enrollments.major'])
            ->findOrFail($student_id);

        $majorName = $student->enrollments->first()?->major?->name ?? 'N/A';

        // 2. Fetch Scores
        // 🟢 FIX 1: Use whereHas('exam') to ensure we only get scores linked to an existing exam
        // OR handle the nulls in the loop below. I will keep it loose here but fix the loop.
        $rawScores = Score::with(['subject', 'exam.term', 'scoreType'])
            ->where('student_id', $student_id)
            ->get();

        $grouped = $rawScores->groupBy(function ($score) {
            // 🟢 FIX 2: Handle NULL Exam or NULL Exam Date
            // If exam is null, try to use the score's created_at year, otherwise 'N/A'
            $date = $score->exam?->exam_date ?? $score->created_at;

            return $date ? Carbon::parse($date)->year : 'Unknown Year';
        })->map(function ($scoresInYear, $year) {

            // Inside Year, Group by Semester (Term)
            $semesters = $scoresInYear->groupBy(function ($score) {
                // 🟢 FIX 3: Null safe operator for term name
                return $score->exam?->term?->name ?? 'Unknown Semester';
            })->map(function ($scoresInSem, $semName) {

                // Inside Semester, Group by Subject
                $subjects = $scoresInSem->groupBy('subject_id')->map(function ($subjectScores) {

                    $subject = $subjectScores->first()->subject;

                    // Handle case where subject relation might be broken
                    if (!$subject) return null;

                    $totalScore = $subjectScores->sum('score');

                    // Detail breakdown
                    $details = $subjectScores->map(function ($s) {
                        return [
                            'type' => $s->scoreType->name ?? 'General',
                            'score' => $s->score,
                            'max'   => $s->scoreType->max_score ?? 100
                        ];
                    });

                    return [
                        'subject' => $subject->name,
                        'credits' => $subject->credit_score ?? 3,
                        'score'   => $totalScore,
                        'grade'   => $this->calculateGrade($totalScore),
                        'gpa_point' => $this->calculateGPAPoint($totalScore),
                        'details' => $details
                    ];
                })->filter(); // Remove null subjects

                // Calculate Semester GPA
                $totalPoints = $subjects->sum(fn($s) => $s['gpa_point'] * $s['credits']);
                $totalCredits = $subjects->sum('credits');
                $gpa = $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0;

                return [
                    'semester_name' => $semName,
                    'gpa' => $gpa,
                    'credits' => $totalCredits,
                    'courses' => $subjects->values()
                ];
            });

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
                'semesters' => $semesters->sortBy('semester_name')
            ];
        })
            ->filter(function ($group) {
                // Optional: Remove groups where year is 'Unknown Year' if you want
                return $group['year'] !== 'Unknown Year';
            })
            ->sortByDesc('year');

        return inertia('Educational/Score/Transcript/Show', [
            'student' => [
                'name' => ($student->userInformation->latin_last_name ?? '') . ' ' . ($student->userInformation->latin_first_name ?? ''),
                'code' => $student->code,
                'major' => $majorName,
            ],
            'academic_history' => $grouped->values()
        ]);
    }



    private function generateTranscriptView($student_id)
    {
        // ... Your existing logic for Show ...
        // Just for context:
        $student = Student::with(['userInformation', 'enrollments.major'])->findOrFail($student_id);
        $majorName = $student->enrollments->first()?->major?->name ?? 'N/A';
        $rawScores = Score::with(['subject', 'exam.term', 'scoreType', 'exam'])->where('student_id', $student_id)->get();

        // ... grouping logic ...
        // (Copy the grouping logic from previous answer)
        $grouped = $rawScores->groupBy(function ($score) {
            $date = $score->exam?->exam_date ?? $score->created_at;
            return $date ? Carbon::parse($date)->year : 'Unknown Year';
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







    private function calculateGrade($score)
    {
        if ($score >= 85) return 'A';
        if ($score >= 80) return 'B+';
        if ($score >= 70) return 'B';
        if ($score >= 65) return 'C+';
        if ($score >= 50) return 'C';
        if ($score >= 45) return 'D';
        if ($score >= 40) return 'E';
        return 'F';
    }

    private function calculateGPAPoint($score)
    {
        if ($score >= 85) return 4.0;
        if ($score >= 80) return 3.5;
        if ($score >= 70) return 3.0;
        if ($score >= 65) return 2.5;
        if ($score >= 50) return 2.0;
        if ($score >= 45) return 1.5;
        if ($score >= 40) return 1.0;
        return 0.0;
    }
}
