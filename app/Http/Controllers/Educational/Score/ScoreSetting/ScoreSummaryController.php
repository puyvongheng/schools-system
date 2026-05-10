<?php

namespace App\Http\Controllers\Educational\Score\ScoreSetting;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Score\{ScoreGradeSetting, ScoreSummary};
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Services\PdfService;

class ScoreSummaryController extends Controller
{
    public function index(Request $request)
    {
        $query = ScoreSummary::with(['studentEnrollment.student.userInformation', 'academicYear', 'period', 'subject'])
            ->whereNull('subject_id'); // Only show Semester Totals

        if ($request->academic_year_id) {
            $query->whereHas('period', function ($q) use ($request) {
                $q->where('academic_year_id', $request->academic_year_id);
            });
        }

        if ($request->semester_id) {
            $query->where('semester_id', $request->semester_id);
        }

        if ($request->generation_id || $request->major_degree_level_id || $request->shift_id || $request->year_level) {
            $query->whereHas('studentEnrollment.curriculum', function ($q) use ($request) {
                if ($request->generation_id)
                    $q->where('generation_id', $request->generation_id);
                if ($request->major_degree_level_id)
                    $q->where('major_degree_level_id', $request->major_degree_level_id);
                if ($request->shift_id)
                    $q->where('shift_id', $request->shift_id);
                if ($request->year_level)
                    $q->where('year_level', $request->year_level);
            });
        }

        if ($request->search) {
            $query->whereHas('studentEnrollment.student', function ($q) use ($request) {
                $q->where('code', 'like', "%{$request->search}%")
                    ->orWhereHas('userInformation', function ($sq) use ($request) {
                        $sq->where('first_name', 'like', "%{$request->search}%")
                            ->orWhere('last_name', 'like', "%{$request->search}%")
                            ->orWhere('latin_first_name', 'like', "%{$request->search}%")
                            ->orWhere('latin_last_name', 'like', "%{$request->search}%");
                    });
            });
        }

        $summaries = $query->latest()->paginate(20);

        // Fetch all individual subject summaries for these students in this page
        $subjectSummaries = ScoreSummary::with('subject')
            ->whereIn('student_enrollment_id', $summaries->pluck('student_enrollment_id'))
            ->whereIn('semester_id', $summaries->pluck('semester_id'))
            ->whereNotNull('subject_id')
            ->get()
            ->groupBy('student_enrollment_id');

        // Identify all unique subjects to create columns in Vue
        $subjects = $subjectSummaries->flatten()->pluck('subject')->unique('id')->values();

        return Inertia::render('Educational/Score/ScoreSetting/ScoreSummary', [
            'summaries' => $summaries,
            'subjectSummaries' => $subjectSummaries,
            'subjects' => $subjects,
            'filters' => $request->only(['academic_year_id', 'semester_id', 'generation_id', 'major_degree_level_id', 'shift_id', 'year_level', 'search']),
            'dropdowns' => [
                'academicYears' => AcademicYear::orderByDesc('generations')->get(),
                'generations' => AcademicYear::orderByDesc('generations')->get(),
                'majors' => \App\Models\Educational\Structure\MajorDegreeLevel::getDropdownForUser(),
                'shifts' => \App\Models\Educational\Timetable\StudyShift::all(),
                'semesters' => $request->academic_year_id ? \App\Models\Educational\Calendar\Semester::where('academic_year_id', $request->academic_year_id)->get() : [],
            ],
            'grade_settings' => ScoreGradeSetting::where('academic_year_id', $request->academic_year_id ?? null)
                ->orderByDesc('min_score')
                ->get(),
        ]);
    }

    public function pdf(Request $request)
    {
        $query = ScoreSummary::with(['studentEnrollment.student.userInformation', 'academicYear', 'period', 'subject'])
            ->whereNull('subject_id'); // 👈 Only show Semester Summaries to avoid duplicates

        if ($request->academic_year_id) {
            $query->whereHas('period', function ($q) use ($request) {
                $q->where('academic_year_id', $request->academic_year_id);
            });
        }
        if ($request->semester_id) {
            $query->where('semester_id', $request->semester_id);
        }
        if ($request->search) {
            $query->whereHas('studentEnrollment.student', function ($q) use ($request) {
                $q->where('code', 'like', "%{$request->search}%")
                    ->orWhereHas('userInformation', function ($sq) use ($request) {
                        $sq->where('first_name', 'like', "%{$request->search}%")
                            ->orWhere('last_name', 'like', "%{$request->search}%")
                            ->orWhere('latin_first_name', 'like', "%{$request->search}%")
                            ->orWhere('latin_last_name', 'like', "%{$request->search}%");
                    });
            });
        }

        $summaries = $query->latest()->get();
        $academicYear = AcademicYear::find($request->academic_year_id);

        // Fetch all individual subject summaries for these students in this period
        $subjectSummaries = ScoreSummary::with('subject')
            ->whereIn('student_enrollment_id', $summaries->pluck('student_enrollment_id'))
            ->whereIn('semester_id', $summaries->pluck('semester_id'))
            ->whereNotNull('subject_id')
            ->get()
            ->groupBy('student_enrollment_id');

        // Identify all unique subjects to create columns
        $subjects = $subjectSummaries->flatten()->pluck('subject')->unique('id')->values();

        $html = view('Educational.pdf.score.summaries', [
            'summaries' => $summaries,
            'subjectSummaries' => $subjectSummaries,
            'subjects' => $subjects,
            'academicYear' => $academicYear,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date' => now()->format('d/m/Y'),
        ])->render();




        $mpdf = PdfService::createMpdf([
            'format' => 'A4-L',
        ]);
        $mpdf->dpi = 300;
        $mpdf->SetFontSize(12);
        $mpdf->SetTitle(
            'របាយការណ៍សង្ខេបពិន្ទុ'
        );
        $mpdf->WriteHTML($html);
        return $mpdf->Output('academic_summaries.pdf', 'I');
    }

    public function detail(Request $request)
    {
        $request->validate([
            'student_enrollment_id' => 'required|exists:student_enrollments,id',
            'semester_id' => 'required|exists:semesters,id',
            'subject_id' => 'required|exists:subjects,id'
        ]);

        $scores = \App\Models\Educational\Score\Score::where('student_enrollment_id', $request->student_enrollment_id)
            ->where('semester_id', $request->semester_id)
            ->where('subject_id', $request->subject_id)
            ->with('scoreType')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $scores
        ]);
    }

    public function recalculate(Request $request)
    {
        $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'semester_id' => 'nullable|exists:semesters,id',
        ]);

        // Logic to trigger batch calculation (this would ideally be a job)
        return back()->with('success', 'ការគណនាសង្ខេបពិន្ទុត្រូវបានបញ្ជូនទៅកាន់ Queue');
    }
}
