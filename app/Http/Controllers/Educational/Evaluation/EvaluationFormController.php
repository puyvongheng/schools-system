<?php
namespace App\Http\Controllers\Educational\Evaluation;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Timetable\StudyShift;
use App\Models\Educational\Evaluation\Evaluation;
use App\Models\Educational\Evaluation\EvaluationCriteria;
use App\Models\Educational\Evaluation\EvaluationForm;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class EvaluationFormController extends Controller
{
    public function index(Request $request)
    {
        $query = EvaluationForm::with(['academicYear', 'semester', 'teachers.userInformation'])
            ->withCount(['criteria', 'evaluations', 'teachers'])
            ->withAvg('allScores', 'score');

        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }
        if ($request->semester_id) {
            $query->where('semester_id', $request->semester_id);
        }
        if ($request->year_level) {
            $query->where('year_level', $request->year_level);
        }

        $forms = $query->latest()->get();
        $forms->loadMissing(['teachers.userInformation', 'academicYear', 'semester']);
        $academicYears = AcademicYear::orderBy('generations', 'desc')->get();
        $semesters = Semester::orderBy('name')->get();

        return Inertia::render('Educational/Evaluation/Forms/Index', [
            'forms' => $forms,
            'filters' => $request->only(['academic_year_id', 'semester_id', 'year_level']),
            'academicYears' => $academicYears,
            'semesters' => $semesters,
        ]);
    }

    public function create()
    {
        $criteria = EvaluationCriteria::where('is_active', true)->orderBy('code')->get();
        $teachers = Teacher::with('userInformation')->get()->map(fn($t) => [
            'id' => $t->id,
            'name' => $t->userInformation->full_name ?? $t->code,
        ]);
        $shifts = StudyShift::all();
        $majorDegreeLevels = MajorDegreeLevel::with(['major', 'degreeLevel'])->get()->map(fn($mdl) => [
            'id' => $mdl->id,
            'name' => ($mdl->major->name ?? '') . ' (' . ($mdl->degreeLevel->name ?? '') . ')',
        ]);
        $academicYears = AcademicYear::orderBy('generations', 'desc')->get();
        $semesters = Semester::orderBy('name')->get();
        return Inertia::render('Educational/Evaluation/Forms/Form', [
            'criteria' => $criteria,
            'teachers' => $teachers,
            'shifts' => $shifts,
            'majorDegreeLevels' => $majorDegreeLevels,
            'academicYears' => $academicYears,
            'semesters' => $semesters,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'criteria_ids' => 'required|array',
            'criteria_ids.*' => 'exists:evaluation_criteria,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'semester_id' => 'nullable|exists:semesters,id',
            'major_degree_level_id' => 'nullable|exists:major_degree_levels,id',
            'study_shift_id' => 'nullable|exists:study_shifts,id',
            'year_level' => 'nullable|integer|between:1,5',
            'teacher_ids' => 'nullable|array',
            'teacher_ids.*' => 'exists:teachers,id',
            'expires_at' => 'nullable|date',
            'requires_login' => 'boolean',
            'response_limit' => 'nullable|integer|min:1',
            'max_score' => 'nullable|integer|min:2|max:10',
            'rating_type' => 'nullable|string|in:numeric,star,option',
            'score_labels' => 'nullable|array',
        ]);

        DB::transaction(function () use ($request) {
            $form = EvaluationForm::create([
                'title' => $request->title,
                'description' => $request->description,
                'academic_year_id' => $request->academic_year_id,
                'semester_id' => $request->semester_id,
                'major_degree_level_id' => $request->major_degree_level_id,
                'study_shift_id' => $request->study_shift_id,
                'year_level' => $request->year_level,
                'expires_at' => $request->expires_at,
                'requires_login' => $request->requires_login ?? false,
                'response_limit' => $request->response_limit,
                'is_active' => true,
                'settings' => [
                    'max_score' => $request->max_score ?? 5,
                    'rating_type' => $request->rating_type ?? 'numeric',
                    'one_ip_limit' => $request->one_ip_limit ?? false,
                    'allowed_ips' => $request->allowed_ips ?? '',
                    'score_labels' => $request->score_labels ?? [
                        1 => 'Poor',
                        2 => 'Fair',
                        3 => 'Average',
                        4 => 'Good',
                        5 => 'Excellent'
                    ]
                ]
            ]);

            $criteriaData = [];
            foreach ($request->criteria_ids as $index => $id) {
                $criteriaData[$id] = ['sort_order' => $index];
            }
            $form->criteria()->sync($criteriaData);

            if ($request->teacher_ids) {
                $form->teachers()->sync($request->teacher_ids);
            }
        });

        return redirect()->route('evaluation.forms.index')->with('success', 'Form created successfully!');
    }

    public function autoCreate()
    {
        // Get all active curriculums with their relationships
        $curriculums = \App\Models\Educational\Curriculum\Curriculum::with(['majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel'])
            ->where('is_active', true)
            ->get();

        // Group curriculums by the keys that define a unique Evaluation Form (Major, Year, Semester, Shift)
        // This ensures that if there are multiple groups/classes for the same major, all their teachers are included.
        $groupedCurriculums = $curriculums->groupBy(function ($item) {
            return $item->academic_year_id . '-' . $item->semester_id . '-' . $item->major_degree_level_id . '-' . $item->shift_id . '-' . $item->year_level;
        });

        $activeCriteriaIds = \App\Models\Educational\Evaluation\EvaluationCriteria::where('is_active', true)
            ->orderBy('code')
            ->pluck('id')
            ->toArray();

        if (empty($activeCriteriaIds)) {
            return back()->with('error', 'No active evaluation criteria found. Please create criteria first.');
        }

        $createdCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use ($groupedCurriculums, $activeCriteriaIds, &$createdCount, &$skippedCount) {
            foreach ($groupedCurriculums as $key => $items) {
                $firstCurriculum = $items->first();

                // Check if an evaluation form already exists for this unique combination
                $exists = EvaluationForm::where([
                    'academic_year_id' => $firstCurriculum->academic_year_id,
                    'semester_id' => $firstCurriculum->semester_id,
                    'major_degree_level_id' => $firstCurriculum->major_degree_level_id,
                    'study_shift_id' => $firstCurriculum->shift_id,
                    'year_level' => $firstCurriculum->year_level,
                ])->exists();

                if ($exists) {
                    $skippedCount++;
                    continue;
                }

                // Collect ALL unique teacher IDs from ALL curriculum records in this group
                $curriculumIds = $items->pluck('id')->toArray();
                $teacherIds = \App\Models\Educational\Curriculum\CurriculumSubject::whereIn('curriculum_id', $curriculumIds)
                    ->whereNotNull('teacher_id')
                    ->pluck('teacher_id')
                    ->unique()
                    ->toArray();

                if (empty($teacherIds)) {
                    $skippedCount++;
                    continue;
                }

                $majorName = $firstCurriculum->majorDegreeLevel->major->name ?? 'Major';
                $degreeName = $firstCurriculum->majorDegreeLevel->degreeLevel->name ?? '';
                $formTitle = "ការវាយតម្លៃ៖ {$majorName} ({$degreeName}) - ឆ្នាំទី{$firstCurriculum->year_level} ឆមាស{$firstCurriculum->semester_id}";

                // Create the form
                $form = EvaluationForm::create([
                    'title' => $formTitle,
                    'description' => "ប្រព័ន្ធវាយតម្លៃស្វ័យប្រវត្តិតាមកម្មវិធីសិក្សា (Auto-generated)",
                    'academic_year_id' => $firstCurriculum->academic_year_id,
                    'semester_id' => $firstCurriculum->semester_id,
                    'major_degree_level_id' => $firstCurriculum->major_degree_level_id,
                    'study_shift_id' => $firstCurriculum->shift_id,
                    'year_level' => $firstCurriculum->year_level,
                    'is_active' => true,
                    'requires_login' => false,
                    'settings' => [
                        'max_score' => 5,
                        'rating_type' => 'numeric',
                        'one_ip_limit' => true,
                        'score_labels' => [
                            1 => 'Poor',
                            2 => 'Fair',
                            3 => 'Average',
                            4 => 'Good',
                            5 => 'Excellent'
                        ]
                    ]
                ]);

                // Sync criteria (order by code)
                $criteriaData = [];
                foreach ($activeCriteriaIds as $index => $id) {
                    $criteriaData[$id] = ['sort_order' => $index];
                }
                $form->criteria()->sync($criteriaData);

                // Sync all gathered teachers
                $form->teachers()->sync($teacherIds);

                $createdCount++;
            }
        });

        return back()->with('success', "បង្កើតបានជោគជ័យ៖ {$createdCount} ទម្រង់, រួចរាល់ហើយ៖ {$skippedCount} (មានរួចហើយ ឬមិនមានគ្រូ)");
    }

    public function edit(EvaluationForm $form)
    {
        $form->load(['criteria', 'teachers']);
        $criteria = EvaluationCriteria::where('is_active', true)->orderBy('code')->get();
        $teachers = Teacher::with('userInformation')->get()->map(fn($t) => [
            'id' => $t->id,
            'name' => $t->userInformation->full_name ?? $t->code,
        ]);
        $shifts = StudyShift::all();
        $majorDegreeLevels = MajorDegreeLevel::with(['major', 'degreeLevel'])->get()->map(fn($mdl) => [
            'id' => $mdl->id,
            'name' => ($mdl->major->name ?? '') . ' (' . ($mdl->degreeLevel->name ?? '') . ')',
        ]);
        $academicYears = AcademicYear::orderBy('generations', 'desc')->get();
        $semesters = Semester::orderBy('name')->get();
        return Inertia::render('Educational/Evaluation/Forms/Form', [
            'form' => $form,
            'criteria' => $criteria,
            'teachers' => $teachers,
            'shifts' => $shifts,
            'majorDegreeLevels' => $majorDegreeLevels,
            'academicYears' => $academicYears,
            'semesters' => $semesters,
        ]);
    }

    public function update(Request $request, EvaluationForm $form)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'criteria_ids' => 'required|array',
            'criteria_ids.*' => 'exists:evaluation_criteria,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'semester_id' => 'nullable|exists:semesters,id',
            'major_degree_level_id' => 'nullable|exists:major_degree_levels,id',
            'study_shift_id' => 'nullable|exists:study_shifts,id',
            'year_level' => 'nullable|integer|between:1,5',
            'teacher_ids' => 'nullable|array',
            'teacher_ids.*' => 'exists:teachers,id',
            'expires_at' => 'nullable|date',
            'requires_login' => 'boolean',
            'response_limit' => 'nullable|integer|min:1',
            'max_score' => 'nullable|integer|min:2|max:10',
            'rating_type' => 'nullable|string|in:numeric,star,option',
            'score_labels' => 'nullable|array',
        ]);

        DB::transaction(function () use ($request, $form) {
            $form->update([
                'title' => $request->title,
                'description' => $request->description,
                'academic_year_id' => $request->academic_year_id,
                'semester_id' => $request->semester_id,
                'major_degree_level_id' => $request->major_degree_level_id,
                'study_shift_id' => $request->study_shift_id,
                'year_level' => $request->year_level,
                'expires_at' => $request->expires_at,
                'requires_login' => $request->requires_login ?? false,
                'response_limit' => $request->response_limit,
                'settings' => [
                    'max_score' => $request->max_score ?? 5,
                    'rating_type' => $request->rating_type ?? 'numeric',
                    'one_ip_limit' => $request->one_ip_limit ?? false,
                    'allowed_ips' => $request->allowed_ips ?? '',
                    'score_labels' => $request->score_labels ?? []
                ]
            ]);

            $criteriaData = [];
            foreach ($request->criteria_ids as $index => $id) {
                $criteriaData[$id] = ['sort_order' => $index];
            }
            $form->criteria()->sync($criteriaData);
            $form->teachers()->sync($request->teacher_ids ?? []);
        });

        return redirect()->route('evaluation.forms.index')->with('success', 'Form updated successfully!');
    }

    public function destroy(EvaluationForm $form)
    {
        $form->delete();
        return back()->with('success', 'Form deleted successfully!');
    }

    public function results(EvaluationForm $form, Request $request)
    {
        $query = Evaluation::where('form_id', $form->id)
            ->with(['teacher.userInformation', 'academicYear', 'semester', 'majorDegreeLevel.major', 'studyShift', 'scores.criteria'])
            ->withAvg('scores', 'score');

        // Filter by teacher
        if ($request->teacher_id) {
            $query->where('teacher_id', $request->teacher_id);
        }

        // Sorting
        $sortBy = $request->sort_by ?? 'created_at';
        $sortOrder = $request->sort_order ?? 'desc';

        if ($sortBy === 'avg_score') {
            $query->orderBy('scores_avg_score', $sortOrder);
        } elseif ($sortBy === 'date') {
            $query->orderBy('created_at', $sortOrder);
        } elseif ($sortBy === 'id') {
            $query->orderBy('id', $sortOrder);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $evaluations = $query->paginate(10)->withQueryString();

        return Inertia::render('Educational/Evaluation/Forms/Results', [
            'form' => $form->load('teachers.userInformation'),
            'evaluations' => $evaluations,
            'filters' => $request->only(['teacher_id', 'sort_by', 'sort_order']),
        ]);
    }

    public function export(Request $request)
    {
        $format = $request->format ?? 'xlsx';
        $filename = 'evaluation_forms_' . date('Y-m-d_His') . '.' . $format;

        $writerType = $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX;

        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\EvaluationFormExport, $filename, $writerType);
    }

    public function toggleStatus(EvaluationForm $form)
    {
        $form->update(['is_active' => !$form->is_active]);
        return back()->with('success', 'Status updated successfully.');
    }

    public function exportResults(EvaluationForm $form, Request $request)
    {
        $format = $request->format ?? 'xlsx';
        $filename = 'results_' . str_replace(' ', '_', $form->title) . '_' . date('Y-m-d') . '.' . $format;

        $writerType = $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX;

        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\EvaluationResultExport($form->id), $filename, $writerType);
    }
}
