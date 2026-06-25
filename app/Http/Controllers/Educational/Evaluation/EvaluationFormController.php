<?php

namespace App\Http\Controllers\Educational\Evaluation;

use App\Enums\EvaluatorType;
use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Curriculum\CurriculumSubject;
use App\Models\Educational\Evaluation\Evaluation;
use App\Models\Educational\Evaluation\EvaluationCategory;
use App\Models\Educational\Evaluation\EvaluationCriteria;
use App\Models\Educational\Evaluation\EvaluationForm;
use App\Models\Educational\Structure\Department;
use App\Models\Educational\Structure\Faculty;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Timetable\StudyShift;
use App\Services\PdfService;
use App\Traits\HasAcademicPeriodFilters;
use App\Traits\HasFacultyFilters;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class EvaluationFormController extends Controller implements HasMiddleware
{
    use HasAcademicPeriodFilters ,HasFacultyFilters;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:evaluations.evaluationforms.view', only: ['index', 'results', 'export', 'exportResults', 'getCurriculumData']),
            new Middleware('permission:evaluations.evaluationforms.create', only: ['create', 'store', 'autoCreate']),
            new Middleware('permission:evaluations.evaluationforms.edit', only: ['edit', 'update', 'toggleStatus', 'toggleLogin']),
            new Middleware('permission:evaluations.evaluationforms.delete', only: ['destroy', 'deleteByAcademicYear']),
        ];
    }

    public function index(Request $request)
    {
        $request = $this->setDefaultAcademicPeriodFilters($request);

        $query = EvaluationForm::with(['academicYear', 'generation', 'semester', 'teachers.userInformation', 'teachers.department.faculty', 'majorDegreeLevel.major.department.faculty', 'majorDegreeLevel.degreeLevel', 'studyShift'])
            ->withCount(['criteria', 'evaluations', 'teachers'])
            ->withAvg('allScores', 'score');

        if ($request->generations_id) {
            $query->whereHas('generation', function ($q) use ($request) {
                $q->where('generations', $request->generations_id);
            });
        }
        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }
        if ($request->semester_id) {
            $query->where('semester_id', $request->semester_id);
        }
        if ($request->year_level) {
            $query->where('year_level', $request->year_level);
        }

        // if ($request->faculty_id) {
        //     $query->where(function ($q) use ($request) {

        //         // echo "faculty_id = {$request->faculty_id}";
        //         $q->whereHas('majorDegreeLevel.major.department', function ($sq) use ($request) {
        //             $sq->where('faculty_id', $request->faculty_id);
        //         })->orWhereHas('teachers.department', function ($sq) use ($request) {
        //             $sq->where('faculty_id', $request->faculty_id);
        //         });

        //     });

        // }

        if ($request->faculty_id) {
            // ប្រើ switch ដើម្បីបំបែក Logic ឱ្យដាច់ពីគ្នា
            switch ($request->evaluator_type) {
                case 'student':
                    // ករណីសិស្ស៖ យកតែទម្រង់ណាដែលមាន Major ក្នុងមហាវិទ្យាល័យនេះ
                    $query->whereHas('majorDegreeLevel.major.department', function ($sq) use ($request) {
                        $sq->where('faculty_id', $request->faculty_id);
                    });
                    break;

                case 'management':
                    // ករណីថ្នាក់ដឹកនាំ៖ យកតែទម្រង់ណាដែលមានគ្រូក្នុងមហាវិទ្យាល័យនេះ
                    $query->whereHas('teachers.department', function ($sq) use ($request) {
                        $sq->where('faculty_id', $request->faculty_id);
                    });
                    break;

                default:
                    // ករណីបង្ហាញទាំងអស់ (All)៖ យើងត្រូវច្រោះឱ្យត្រូវតាមប្រភេទរបស់ទម្រង់
                    $query->where(function ($q) use ($request) {
                        // ១. បើជាទម្រង់ Student: ច្រោះយកតែ Major ក្នុង Faculty នោះ
                        $q->where(function ($subQ) use ($request) {
                            $subQ->where('evaluator_type', 'student')
                                ->whereHas('majorDegreeLevel.major.department', function ($sq) use ($request) {
                                    $sq->where('faculty_id', $request->faculty_id);
                                });
                        })
                        // ២. ឬបើជាទម្រង់ Management: ច្រោះយកតែ Teacher ក្នុង Faculty នោះ
                            ->orWhere(function ($subQ) use ($request) {
                                $subQ->where('evaluator_type', 'management')
                                    ->whereHas('teachers.department', function ($sq) use ($request) {
                                        $sq->where('faculty_id', $request->faculty_id);
                                    });
                            });
                    });
                    break;

            }
        }

        if ($request->major_degree_level_id) {
            $query->where('major_degree_level_id', $request->major_degree_level_id);
        }

        if ($request->study_shift_id) {
            $query->where('study_shift_id', $request->study_shift_id);
        }
        if ($request->evaluator_type) {
            $query->where('evaluator_type', $request->evaluator_type);
        }

        // Sorting
        $sortField = $request->sort_field ?? 'created_at';
        $sortOrder = $request->sort_order === 'ascend' ? 'asc' : 'desc';
        if (in_array($sortField, ['id', 'title', 'response_limit', 'evaluations_count', 'criteria_count'])) {
            $query->orderBy($sortField, $sortOrder);
        } else {
            $query->latest();
        }

        $forms = $query->get()->map(function ($form) {
            // Calculate unique students (approximation: total evals / teachers)
            $raw_evaluations = $form->evaluations_count;
            $teachers = $form->teachers_count ?: 1;
            $form->unique_evaluations_count = (int) ceil($raw_evaluations / $teachers);

            // Get total enrolled students for this form's specific curriculum (matching Results logic)
            $curriculum = Curriculum::where([
                'academic_year_id' => $form->academic_year_id,
                'semester_id' => $form->semester_id,
                'major_degree_level_id' => $form->major_degree_level_id,
                'shift_id' => $form->study_shift_id,
                'year_level' => $form->year_level,
            ])->first();

            $form->students_enrolled_count = $curriculum ? $curriculum->enrollments()->count() : 0;

            return $form;
        });

        // $forms = $query->paginate(10)->through(function ($form) {
        //     // Logic គណនាដដែលរបស់បង
        //     $raw_evaluations = $form->evaluations_count;
        //     $teachers = $form->teachers_count ?: 1;
        //     $form->unique_evaluations_count = (int) ceil($raw_evaluations / $teachers);

        //     $curriculum = Curriculum::where([
        //         'academic_year_id' => $form->academic_year_id,
        //         'semester_id' => $form->semester_id,
        //         'major_degree_level_id' => $form->major_degree_level_id,
        //         'shift_id' => $form->study_shift_id,
        //         'year_level' => $form->year_level,
        //     ])->first();

        //     $form->students_enrolled_count = $curriculum ? $curriculum->enrollments()->count() : 0;

        //     return $form;
        // });

        $academicYears = AcademicYear::getCachedList();
        $semesters = $request->academic_year_id ? Semester::getCachedList($request->academic_year_id) : [];
        $categories = EvaluationCategory::withCount('criteria')
            ->get()
            ->filter(fn ($cat) => $cat->criteria_count > 0)
            ->map(fn ($cat) => [
                'id' => $cat->id,
                'name' => $cat->name,
                'criteria_count' => $cat->criteria_count,
            ])->values();

        $user = auth()->user();
        // ១. ឆែកលក្ខខណ្ឌថាគាត់ជា User ធម្មតាដែលត្រូវលាក់/Filter Faculty មែនទេ
        if ($user && ! $user->can('system.users.bypass_faculty_filter') && $user->faculty_id) {
            // ចាប់យកតែ Faculty ណាដែលជារបស់គាត់ផ្ទាល់
            $faculties = Faculty::where('id', $user->faculty_id)->select('id', 'name')->get();
        } else {
            // ២. បើគាត់ជា Admin ឬមានសិទ្ធិ Bypass គឺឲ្យឃើញទាំងអស់ (អាចទាញពី Cache រួមបាន)
            $faculties
              = Faculty::getCachedList();

        }

        $generations = AcademicYear::whereNotNull('generations')->distinct()->orderBy('generations', 'desc')->pluck('generations');
        $majorDegreeLevels = MajorDegreeLevel::getCachedList()
            ->when($request->faculty_id, function ($q) use ($request) {
                $q->filter(function ($mdl) use ($request) {
                    return ($mdl->major->department->faculty_id ?? null) == $request->faculty_id;
                });
            })->map(fn ($mdl) => [
                'id' => $mdl->id,
                'faculty_id' => $mdl->major->department->faculty_id ?? null,
                'name' => ($mdl->major->name ?? '').' ('.($mdl->degreeLevel->name ?? '').')',
            ]);
        $shifts = StudyShift::all();

        return Inertia::render('Educational/Evaluation/Forms/Index', [
            'forms' => $forms,
            'filters' => $request->only(['academic_year_id', 'semester_id', 'year_level', 'faculty_id', 'major_degree_level_id', 'study_shift_id', 'generations_id']),
            'academicYears' => $academicYears,
            'generations' => $generations,
            'semesters' => $semesters,
            'categories' => $categories,
            'faculties' => $faculties,
            'majorDegreeLevels' => $majorDegreeLevels,
            'shifts' => $shifts,
        ]);
    }

    public function create(Request $request)
    {

        $criteria = EvaluationCriteria::getCachedList();

        $teachers = Teacher::with(['userInformation', 'department.faculty'])->get()->map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->userInformation->full_name ?? $t->code,
            'avatar' => $t->userInformation->avatar,
            'departments_id' => $t->departments_id,
            'faculty_id' => $t->department->faculty_id ?? null,
        ]);

        $shifts = StudyShift::all();
        $majorDegreeLevels = MajorDegreeLevel::getCachedList()->map(fn ($mdl) => [
            'id' => $mdl->id,
            'name' => ($mdl->major->name ?? '').' ('.($mdl->degreeLevel->name ?? '').')',
        ]);
        $academicYears = AcademicYear::getCachedList();
        $generations = $academicYears->whereNotNull('generations')->unique('generations')->pluck('generations');
        $semesters = $request->academic_year_id ? Semester::getCachedList($request->academic_year_id) : [];
        $categories = EvaluationCategory::getCachedList();
        $faculties = Faculty::getCachedList();
        $departments = Department::getCachedList();
        $allSubjects = Subject::getCachedList();

        return Inertia::render('Educational/Evaluation/Forms/Form', [
            'criteria' => $criteria,
            'categories' => $categories,
            'teachers' => $teachers,
            'shifts' => $shifts,
            'majorDegreeLevels' => $majorDegreeLevels,
            'academicYears' => $academicYears,
            'generations' => $generations,
            'semesters' => $semesters,
            'subjects' => $allSubjects,
            'faculties' => $faculties,
            'departments' => $departments,
        ]);
    }

    public function store(Request $request)
    {

        $request->validate([
            'title' => 'nullable|string|max:255',
            'category_id' => 'required|exists:evaluation_categories,id',
            'evaluator_type' => 'nullable|string|in:student,management',
            'subject_ids' => 'nullable|array',
            'subject_ids.*' => 'exists:subjects,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'semester_id' => 'required|exists:academic_semesters,id',
            'major_degree_level_id' => 'exclude_if:evaluator_type,management|required|exists:major_degree_levels,id',
            'study_shift_id' => 'exclude_if:evaluator_type,management|required|exists:academic_study_shifts,id',
            'year_level' => 'exclude_if:evaluator_type,management|required|integer|between:1,5',
            'teacher_ids' => 'nullable|array',
            'teacher_ids.*' => 'exists:teachers,id',
            'teacher_subject_pairs' => 'nullable|array',
            'expires_at' => 'nullable|date',
            'requires_login' => 'boolean',
            'response_limit' => 'required|integer|min:1',
            'generations_id' => 'exclude_if:evaluator_type,management|required|exists:academic_years,id',
        ]);

        $formTitle = $request->title;
        if (empty($formTitle)) {
            $academicYear = AcademicYear::find($request->academic_year_id);
            $semester = Semester::find($request->semester_id);
            $yearLevel = $request->year_level;
            if ($request->evaluator_type === 'student') {
                $formTitle =
                    "ការវាយតម្លៃការបង្រៀនរបស់គ្រូ - ឆ្នាំទី {$yearLevel} - ឆមាសទី {$semester?->name} - ឆ្នាំសិក្សា {$academicYear?->name}";
            } elseif ($request->evaluator_type === 'management') {
                // 👇 Faculty (through teachers or direct relation)
                $faculty = null;
                $teacherIds = $request->teacher_ids ?? [];

                if (! empty($teacherIds)) {
                    $faculty = Teacher::with('department.faculty')
                        ->whereIn('id', $teacherIds)
                        ->first()
                        ?->department
                        ?->faculty;
                }

                // 👇 Generation / Academic Year (your generations_id)
                $generation = AcademicYear::find($request->generations_id);

                $formTitle =
                    'ទម្រង់វាយតម្លៃគ្រូ ដោយថ្នាក់ដឹកនាំ'
                    .($faculty ? " - {$faculty->name}" : '')
                    .($generation ? " - {$generation->name}" : '')
                    ." - ឆមាសទី {$semester?->name}"
                    ." - ឆ្នាំសិក្សា {$academicYear?->name}";
            }
        }

        // Prevent Duplicate
        if ($request->evaluator_type === 'student') {

            $exists = EvaluationForm::where([
                'category_id' => $request->category_id,
                'academic_year_id' => $request->academic_year_id,
                'semester_id' => $request->semester_id,
                'major_degree_level_id' => $request->major_degree_level_id,
                'study_shift_id' => $request->study_shift_id,
                'generations_id' => $request->generations_id,
                'year_level' => $request->year_level,
                'evaluator_type' => 'student',
            ])->exists();

            if ($exists) {
                return back()->with('error', 'Evaluation Form នេះមានរួចហើយ! ❌');
            }
        }

        if ($request->evaluator_type === 'management') {

            $exists = EvaluationForm::where([
                'category_id' => $request->category_id,
                'academic_year_id' => $request->academic_year_id,
                'semester_id' => $request->semester_id,
                'evaluator_type' => 'management',
            ])->get()->contains(function ($form) use ($teacherIds) {

                $existingTeacherIds = $form->teachers()
                    ->pluck('teachers.id')
                    ->sort()
                    ->values()
                    ->toArray();

                return $existingTeacherIds === $teacherIds;
            });

            if ($exists) {
                return back()->with('error', 'Management Evaluation Form នេះមានរួចហើយ! ❌');
            }
        }

        DB::transaction(function () use ($request, $formTitle) {
            $form = EvaluationForm::create([
                'title' => $formTitle,

                'category_id' => $request->category_id,
                'evaluator_type' => $request->evaluator_type ?? 'student',
                'subject_id' => $request->subject_ids ? $request->subject_ids[0] : null,
                'academic_year_id' => $request->academic_year_id,
                'semester_id' => $request->semester_id,
                'major_degree_level_id' => $request->major_degree_level_id,
                'study_shift_id' => $request->study_shift_id,
                'generations_id' => $request->generations_id,
                'year_level' => $request->year_level,
                'expires_at' => $request->expires_at,
                'requires_login' => $request->requires_login ?? false,
                'response_limit' => $request->response_limit,
            ]);

            // Auto-sync criteria from category
            $category = EvaluationCategory::with('criteria')->find($request->category_id);
            $criteriaData = [];
            foreach ($category->criteria as $index => $c) {
                $criteriaData[$c->id] = ['sort_order' => $c->sort_order ?? $index];
            }
            $form->criteria()->sync($criteriaData);

            if ($request->teacher_subject_pairs) {
                $form->teachers()->detach();
                foreach ($request->teacher_subject_pairs as $pair) {
                    $form->teachers()->attach($pair['teacher_id'], ['subject_id' => $pair['subject_id']]);
                }
            } elseif ($request->teacher_ids) {
                $form->teachers()->sync($request->teacher_ids);
            }
        });

        return redirect()->route('evaluation.forms.index')->with('success', 'Form created successfully!');
    }

    public function autoCreate(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:evaluation_categories,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'semester_id' => 'nullable|exists:academic_semesters,id',
            'ignore_student_count' => 'nullable|boolean',
        ]);

        $category = EvaluationCategory::with('criteria')->findOrFail($request->category_id);
        $criteriaIds = $category->criteria->pluck('id')->toArray();

        if (empty($criteriaIds)) {
            return back()->with('error', 'The selected template has no criteria. Please add criteria to the template first.');
        }

        // 1.
        //  ពិនិត្យ និងអនុវត្ត Faculty Filter តាមសិទ្ធិរបស់អ្នកប្រើប្រាស់
        $user = auth()->user();
        $facultyId = null;

        if ($user && ! $user->can('system.users.bypass_faculty_filter') && $user->faculty_id) {
            $facultyId = $user->faculty_id; // កំណត់ឱ្យបង្កើតបានតែក្នុង Faculty ខ្លួនឯង
        }

        // Get active curriculums with their relationships, applying filters if provided
        $query = Curriculum::with(['majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel'])->where('is_active', true);

        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }
        if ($request->semester_id) {
            $query->where('semester_id', $request->semester_id);
        }

        // ✅ ដំណោះស្រាយ៖ ឆ្លងទៅស្វែងរក faculty_id នៅក្នុងតារាង departments តាមរយៈ major.department
        if ($facultyId) {
            $query->whereHas('majorDegreeLevel.major.department', function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId);
            });
        }

        $curriculums = $query->get();

        // Group curriculums by the keys that define a unique Evaluation Form (Major, Year, Semester, Shift, Generation)
        $groupedCurriculums = $curriculums->groupBy(function ($item) {
            return $item->academic_year_id.'-'.$item->semester_id.'-'.$item->major_degree_level_id.'-'.$item->shift_id.'-'.$item->year_level.'-'.$item->generation_id;
        });

        if (empty($criteriaIds)) {
            return back()->with('error', 'The selected template has no criteria. Please add criteria to the template first.');
        }

        $createdCount = 0;
        $skippedCount = 0;
        $noStudentsCount = 0;

        $ignoreStudentCount = $request->boolean('ignore_student_count', false);

        if ($user && ! $user->can('system.users.bypass_faculty_filter') && $user->faculty_id) {

            // ចាប់យកតែ Faculty auto create only myfacilty
            $faculties = Faculty::where('id', $user->faculty_id)->select('id', 'name')->get();
        } else {
            // ២. បើគាត់ជា Admin ឬមានសិទ្ធិ Bypass autocreate all ទាំងអស់

        }

        DB::transaction(function () use ($groupedCurriculums, $criteriaIds, $category, $ignoreStudentCount, &$createdCount, &$skippedCount, &$noStudentsCount) {
            foreach ($groupedCurriculums as $key => $items) {
                $firstCurriculum = $items->first();
                $curriculumIds = $items->pluck('id')->toArray();

                // 1. Check student count for this group
                $studentCount = Student::query()
                    ->whereHas('enrollments', function ($q) use ($curriculumIds) {
                        $q->whereIn('curriculum_id', $curriculumIds);
                    })->count();
                if ($studentCount === 0 && ! $ignoreStudentCount) {
                    $noStudentsCount++;

                    continue;
                }

                // 2. Check if an evaluation form already exists
                $exists = EvaluationForm::where([
                    'academic_year_id' => $firstCurriculum->academic_year_id,
                    'semester_id' => $firstCurriculum->semester_id,
                    'major_degree_level_id' => $firstCurriculum->major_degree_level_id,
                    'study_shift_id' => $firstCurriculum->shift_id,
                    'year_level' => $firstCurriculum->year_level,
                    'generations_id' => $firstCurriculum->generation_id,
                ])->exists();

                if ($exists) {
                    $skippedCount++;

                    continue;
                }

                // 3. Collect teacher-subject pairs
                $subjectTeachers = CurriculumSubject::whereIn('curriculum_id', $curriculumIds)
                    ->whereNotNull('teacher_id')
                    ->get();
                if ($subjectTeachers->isEmpty()) {
                    $skippedCount++;

                    continue;
                }
                $majorName = $firstCurriculum->majorDegreeLevel->major->name ?? 'Major';
                $degreeName = $firstCurriculum->majorDegreeLevel->degreeLevel->name ?? '';
                $semesterName = $firstCurriculum->semester->name ?? $firstCurriculum->semester_id;

                $formTitle = "ការវាយតម្លៃ៖ {$majorName} ({$degreeName}) - ឆ្នាំទី{$firstCurriculum->year_level} ឆមាសទី{$semesterName}";

                // 4. Create the form with response limit
                $form = EvaluationForm::create([
                    'title' => $formTitle,
                    'category_id' => $category->id,
                    'evaluator_type' => EvaluatorType::STUDENT,
                    'academic_year_id' => $firstCurriculum->academic_year_id,
                    'generations_id' => $firstCurriculum->generation_id,
                    'semester_id' => $firstCurriculum->semester_id,
                    'major_degree_level_id' => $firstCurriculum->major_degree_level_id,
                    'study_shift_id' => $firstCurriculum->shift_id,
                    'year_level' => $firstCurriculum->year_level,
                    'response_limit' => $studentCount > 0 ? $studentCount : null, // Set limit based on enrolled students
                    'is_active' => true,
                    'requires_login' => ! $ignoreStudentCount,
                ]);

                // Sync criteria
                $criteriaData = [];
                foreach ($criteriaIds as $index => $id) {
                    $criteriaData[$id] = ['sort_order' => $index];
                }
                $form->criteria()->sync($criteriaData);
                // Sync teachers
                $teacherSyncData = [];
                foreach ($subjectTeachers as $st) {
                    $teacherSyncData[$st->teacher_id] = ['subject_id' => $st->subject_id];
                }
                $form->teachers()->sync($teacherSyncData);
                $createdCount++;
            }
        });

        $message = "បង្កើតបានជោគជ័យ៖ {$createdCount} ទម្រង់។ ";
        if ($skippedCount > 0) {
            $message .= "រំលង៖ {$skippedCount} (មានរួចហើយ ឬមិនមានគ្រូ)។ ";
        }
        if ($noStudentsCount > 0) {
            $message .= "រំលង៖ {$noStudentsCount} (មិនមានសិស្សចុះឈ្មោះ)។ ";
        }

        return back()->with('success', $message);
    }

    public function autoCreateManagement(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:evaluation_categories,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'semester_id' => 'required|exists:academic_semesters,id',
            'expires_at' => 'nullable|date',
            'response_limit' => 'nullable|integer|min:1',
        ]);

        $category = EvaluationCategory::with('criteria')->findOrFail($request->category_id);
        $criteriaIds = $category->criteria->pluck('id')->toArray();

        if (empty($criteriaIds)) {
            return back()->with('error', 'The selected template has no criteria. Please add criteria to the template first.');
        }

        // 1. ពិនិត្យ និងអនុវត្ត Faculty Filter តាមសិទ្ធិរបស់អ្នកប្រើប្រាស់
        $user = auth()->user();
        $facultyId = null;

        if ($user && ! $user->can('system.users.bypass_faculty_filter') && $user->faculty_id) {
            $facultyId = $user->faculty_id;
        }

        // We need the Generation from the Academic Year
        $academicYear = AcademicYear::find($request->academic_year_id);
        $semester = Semester::find($request->semester_id);

        // Get all curriculums for the selected year and semester (optional, to link subject if they have one)
        $curriculums = Curriculum::where('academic_year_id', $request->academic_year_id)
            ->where('semester_id', $request->semester_id)
            ->pluck('id');

        $subjectTeachers = CurriculumSubject::whereIn('curriculum_id', $curriculums)
            ->whereNotNull('teacher_id')
            ->get();

        // 2. ទាញយកគ្រូដោយផ្អែកលើ Faculty Filter
        $teacherQuery = Teacher::with('department.faculty');
        if ($facultyId) {
            $teacherQuery->whereHas('department', function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId);
            });
        }
        $teachers = $teacherQuery->get();

        if ($teachers->isEmpty()) {
            return back()->with('error', 'មិនមានសាស្ត្រាចារ្យនៅក្នុងប្រព័ន្ធទេ។');
        }

        // Group teachers by Faculty
        $groupedTeachers = $teachers->groupBy(function ($teacher) {
            return $teacher->department?->faculty_id ?? 'no_faculty';
        });

        // Count management staff per faculty to set the response limit
        $managementCounts = Teacher::with('department')
            ->where('position', '!=', 'teacher')
            ->whereNotNull('departments_id')
            ->get()
            ->groupBy(function ($t) {
                return $t->department?->faculty_id ?? 'no_faculty';
            })
            ->map(function ($group) {
                return $group->count();
            });

        $createdCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use ($groupedTeachers, $subjectTeachers, $criteriaIds, $category, $academicYear, $semester, $request, $managementCounts, &$createdCount, &$skippedCount) {
            foreach ($groupedTeachers as $facultyId => $facultyTeachers) {
                $faculty = $facultyId !== 'no_faculty' ? Faculty::find($facultyId) : null;
                $teacherIds = $facultyTeachers->pluck('id')->sort()->values()->toArray();

                $exists = EvaluationForm::where([
                    'category_id' => $category->id,
                    'academic_year_id' => $academicYear->id,
                    'semester_id' => $semester->id,
                    'evaluator_type' => EvaluatorType::MANAGEMENT,
                ])->get()->contains(function ($form) use ($teacherIds) {
                    $existingTeacherIds = $form->teachers()->pluck('teachers.id')->sort()->values()->toArray();

                    return $existingTeacherIds === $teacherIds;
                });

                if ($exists) {
                    $skippedCount++;

                    continue;
                }

                $formTitle = 'ទម្រង់វាយតម្លៃគ្រូ ដោយថ្នាក់ដឹកនាំ'
                    .($faculty ? " - {$faculty->name}" : '')
                    .($academicYear->generations ? " - ជំនាន់ទី {$academicYear->generations}" : '')
                    ." - ឆមាសទី {$semester->name}"
                    ." - ឆ្នាំសិក្សា {$academicYear->name}";

                $calculatedLimit = $managementCounts[$facultyId] ?? 1;

                $form = EvaluationForm::create([
                    'title' => $formTitle,
                    'category_id' => $category->id,
                    'evaluator_type' => EvaluatorType::MANAGEMENT,
                    'academic_year_id' => $academicYear->id,
                    'semester_id' => $semester->id,
                    'generations_id' => null,
                    'expires_at' => $request->expires_at ?? null,
                    'response_limit' => $request->response_limit ?? max(1, $calculatedLimit),
                    'is_active' => true,
                    'requires_login' => true,
                ]);

                // Sync criteria
                $criteriaData = [];
                foreach ($criteriaIds as $index => $id) {
                    $criteriaData[$id] = ['sort_order' => $index];
                }
                $form->criteria()->sync($criteriaData);

                // Sync teachers
                $teacherSyncData = [];
                foreach ($facultyTeachers as $teacher) {
                    $st = $subjectTeachers->where('teacher_id', $teacher->id)->first();
                    $teacherSyncData[$teacher->id] = ['subject_id' => null];

                    // $teacherSyncData[$teacher->id] = ['subject_id' => $st ? $st->subject_id : null];
                }
                $form->teachers()->sync($teacherSyncData);

                $createdCount++;
            }
        });

        $message = "បង្កើតទម្រង់ថ្នាក់ដឹកនាំបានជោគជ័យ៖ {$createdCount} ទម្រង់។ ";
        if ($skippedCount > 0) {
            $message .= "រំលង៖ {$skippedCount} (មានរួចហើយ)។ ";
        }

        return back()->with('success', $message);
    }

    public function edit(Request $request, EvaluationForm $form)
    {
        $form->load(['criteria', 'teachers']);
        $hasEvaluations = $form->evaluations()->exists();
        $criteria = EvaluationCriteria::getCachedList();
        $teachers = Teacher::with(['userInformation', 'department.faculty'])->get()->map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->userInformation->full_name ?? $t->code,
            'avatar' => $t->userInformation->avatar,
            'departments_id' => $t->departments_id,
            'faculty_id' => $t->department->faculty_id ?? null,
        ]);
        $shifts = StudyShift::all();
        $majorDegreeLevels = MajorDegreeLevel::getCachedList()->map(fn ($mdl) => [
            'id' => $mdl->id,
            'name' => ($mdl->major->name ?? '').' ('.($mdl->degreeLevel->name ?? '').')', ]);
        $academicYears = AcademicYear::getCachedList();
        $generations = $academicYears->whereNotNull('generations')->unique('generations')->pluck('generations');
        $selectedAcademicYearId = $request->academic_year_id ?? $form->academic_year_id;
        $semesters = $selectedAcademicYearId ? Semester::getCachedList($selectedAcademicYearId) : [];
        $categories = EvaluationCategory::getCachedList();
        $faculties = Faculty::getCachedList();
        $departments = Department::getCachedList();
        $allSubjects = Subject::getCachedList();

        return Inertia::render('Educational/Evaluation/Forms/Form', [
            'form' => $form,
            'hasEvaluations' => $hasEvaluations,
            'criteria' => $criteria,
            'categories' => $categories,
            'teachers' => $teachers,
            'shifts' => $shifts,
            'majorDegreeLevels' => $majorDegreeLevels,
            'academicYears' => $academicYears,
            'generations' => $generations,
            'semesters' => $semesters,
            'subjects' => $allSubjects,
            'faculties' => $faculties,
            'departments' => $departments,
        ]);
    }

    public function update(Request $request, EvaluationForm $form)
    {

        // ១. ឆែកមើលថាតើទម្រង់នេះមានសិស្ស/គណៈគ្រប់គ្រងវាយតម្លៃហើយឬនៅ
        $hasEvaluations = $form->evaluations()->exists();
        $request->validate([
            'title' => 'required|string|max:255',
            'expires_at' => 'nullable|date',
            'requires_login' => 'boolean',
            'response_limit' => 'nullable|integer|min:1',
            // បើមិនទាន់មានការវាយតម្លៃ គឺតម្រូវឱ្យមាន (required) បើមានហើយ សេតត្រឹម nullable បានហើយ
            'category_id' => $hasEvaluations ? 'nullable' : 'required|exists:evaluation_categories,id',
            'evaluator_type' => 'nullable|string|in:student,management',
            'academic_year_id' => $hasEvaluations ? 'nullable' : 'required|exists:academic_years,id',
            'semester_id' => $hasEvaluations ? 'nullable' : 'required|exists:academic_semesters,id',
            'major_degree_level_id' => $hasEvaluations ? 'nullable' : 'exclude_if:evaluator_type,management|required|exists:major_degree_levels,id',
            'study_shift_id' => $hasEvaluations ? 'nullable' : 'exclude_if:evaluator_type,management|required|exists:academic_study_shifts,id',
            'year_level' => $hasEvaluations ? 'nullable' : 'exclude_if:evaluator_type,management|required|integer|between:1,5',
            'generations_id' => $hasEvaluations ? 'nullable' : 'exclude_if:evaluator_type,management|required|exists:academic_years,id',
            'subject_ids' => 'nullable|array',
            'subject_ids.*' => 'exists:subjects,id',
            'teacher_ids' => 'nullable|array',
            'teacher_ids.*' => 'exists:teachers,id',
            'teacher_subject_pairs' => 'nullable|array',
        ]);
        DB::transaction(function () use ($request, $form, $hasEvaluations) {

            // ៣. រៀបចំទិន្នន័យសម្រាប់ Update
            // Field ៤ នេះកែបានជានិច្ច ទោះមានការវាយតម្លៃហើយក៏ដោយ
            $updateData = [
                'title' => $request->title,
                'expires_at' => $request->expires_at,
                'requires_login' => $request->requires_login ?? false,
                'response_limit' => $request->response_limit,
            ];
            // បើមិនទាន់មានការវាយតម្លៃទេ ទើបយើងអនុញ្ញាតឱ្យផ្លាស់ប្តូរ Structural Fields ទាំងនេះបាន
            if (! $hasEvaluations) {
                $updateData['category_id'] = $request->category_id;
                $updateData['evaluator_type'] = $request->evaluator_type ?? 'student';
                $updateData['subject_id'] = $request->subject_ids ? $request->subject_ids[0] : null;
                $updateData['academic_year_id'] = $request->academic_year_id;
                $updateData['semester_id'] = $request->semester_id;
                $updateData['major_degree_level_id'] = $request->major_degree_level_id;
                $updateData['study_shift_id'] = $request->study_shift_id;
                $updateData['generations_id'] = $request->generations_id;
                $updateData['year_level'] = $request->year_level;
            }
            $form->update($updateData);
            // ៤. គ្រប់គ្រងការ Sync Criteria និង Teachers
            if (! $hasEvaluations) {
                // កែ Criteria ទៅតាម Category ថ្មីបាន តែបើមានការវាយតម្លៃហើយ ដាច់ខាតមិនឱ្យដូរឡើយ
                $category = EvaluationCategory::with('criteria')->find($request->category_id);
                if ($category) {
                    $criteriaData = [];
                    foreach ($category->criteria as $index => $c) {
                        $criteriaData[$c->id] = ['sort_order' => $c->sort_order ?? $index];
                    }
                    $form->criteria()->sync($criteriaData);
                }
                // កែគ្រូ និងមុខវិជ្ជាបាន តែបើមានការវាយតម្លៃហើយ ក៏មិនឱ្យដូរដែរដើម្បីការពាររបាយការណ៍លទ្ធផល (Results)
                if ($request->teacher_subject_pairs) {
                    $form->teachers()->detach();
                    foreach ($request->teacher_subject_pairs as $pair) {
                        $form->teachers()->attach($pair['teacher_id'], ['subject_id' => $pair['subject_id']]);
                    }
                } else {
                    $form->teachers()->sync($request->teacher_ids ?? []);
                }
            }
        });
        // ៥. ផ្ញើសារទៅកាន់ Front-end ឱ្យដឹងថា Update ក្នុងលក្ខខណ្ឌណា
        $message = $hasEvaluations
            ? 'ទម្រង់ត្រូវបានកែប្រែដោយជោគជ័យ! (កែបានតែព័ត៌មានទូទៅប៉ុណ្ណោះ ព្រោះមានទិន្នន័យវាយតម្លៃរួចហើយ)'
            : 'ទម្រង់ត្រូវបានកែប្រែទាំងស្រុងដោយជោគជ័យ!';

        return redirect()->route('evaluation.forms.index')->with('success', $message);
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

        $evaluations = Inertia::defer(fn () => $query->paginate(10)->withQueryString());

        // ── Get Enrolled Students & Participation ────────────────
        $curriculum = Curriculum::where([
            'academic_year_id' => $form->academic_year_id,
            'semester_id' => $form->semester_id,
            'major_degree_level_id' => $form->major_degree_level_id,
            'shift_id' => $form->study_shift_id,
            'year_level' => $form->year_level,
        ])->first();

        $enrolledStudents = collect();
        if ($curriculum) {
            // Fetch all submitted hashes for this form to compare
            $allHashes = Evaluation::where('form_id', $form->id)
                ->pluck('hashed_student_token')
                ->toArray();

            $enrolledStudents = Inertia::defer(fn () => $curriculum->enrollments()
                ->with(['student.userInformation'])
                ->get()
                ->map(function ($enrollment) use ($form, $allHashes) {
                    $student = $enrollment->student;
                    $hasEvaluated = false;

                    // Get the user ID used for hashing (Evaluation uses auth()->id() which is the User ID)
                    $userId = $student?->userInformation?->user_id ?? $student?->id;

                    // A student might evaluate multiple teachers in the same form
                    // We check if any of the possible hashes for this student exist in the DB
                    if ($userId) {
                        foreach ($form->teachers as $teacher) {
                            $expectedToken = Evaluation::generate_hash(
                                $userId,
                                $teacher->id,
                                $form->id,
                                $form->academic_year_id
                            );

                            if (in_array($expectedToken, $allHashes)) {
                                $hasEvaluated = true;
                                break;
                            }
                        }
                    }

                    return [
                        'id' => $enrollment->student_id,
                        'name' => $student?->userInformation?->full_name ?? $student?->code,
                        'avatar' => $student?->userInformation?->avatar ? asset('storage/'.$student->userInformation->avatar) : null,
                        'has_evaluated' => $hasEvaluated,
                        'enrollment_status' => $enrollment->status,
                    ];
                }));
        }

        return Inertia::render('Educational/Evaluation/Forms/Results', [
            'form' => $form->load(['teachers.userInformation', 'academicYear', 'semester', 'majorDegreeLevel.major', 'studyShift']),
            'evaluations' => $evaluations,
            'enrolledStudents' => $enrolledStudents,
            'filters' => $request->only(['teacher_id', 'sort_by', 'sort_order']),
        ]);
    }

    public function export(Request $request)
    {
        $format = $request->format ?? 'xlsx';
        $filename = 'evaluation_forms_'.date('Y-m-d_His');

        $query = EvaluationForm::with(['academicYear', 'semester', 'majorDegreeLevel.major.department.faculty', 'majorDegreeLevel.degreeLevel', 'studyShift'])
            ->withCount(['criteria', 'evaluations', 'teachers'])
            ->withAvg('allScores', 'score');

        // Re-apply same filters as index
        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }
        if ($request->semester_id) {
            $query->where('semester_id', $request->semester_id);
        }
        if ($request->year_level) {
            $query->where('year_level', $request->year_level);
        }
        if ($request->faculty_id) {
            $query->whereHas('majorDegreeLevel.major.department', function ($q) use ($request) {
                $q->where('faculty_id', $request->faculty_id);
            });
        }
        if ($request->major_degree_level_id) {
            $query->where('major_degree_level_id', $request->major_degree_level_id);
        }
        if ($request->study_shift_id) {
            $query->where('study_shift_id', $request->study_shift_id);
        }

        $forms = $query->latest()->get()->map(function ($form) {
            if ($form->teachers_count > 0) {
                $form->evaluations_count = ceil($form->evaluations_count / $form->teachers_count);
            }

            return $form;
        });

        if ($format === 'pdf') {
            $html = view('Educational.pdf.evaluation.forms', [
                'forms' => $forms,
                'exportedBy' => auth()->user()->email ?? 'System',
                'date' => now()->format('d/m/Y'),
            ])->render();

            $mpdf = PdfService::createMpdf([
                'format' => 'A4-L', // Landscape for more columns
            ]);

            $mpdf->SetTitle('របាយការណ៍បញ្ជីទម្រង់វាយតម្លៃ');
            $mpdf->WriteHTML($html);

            return $mpdf->Output($filename.'.pdf', 'I');
        }

        $writerType = $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX;

        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\EvaluationFormExport($forms), $filename.'.'.$format, $writerType);
    }

    public function exportResults(EvaluationForm $form, Request $request)
    {
        $format = $request->format ?? 'xlsx';
        $filename = 'results_'.str_replace(' ', '_', $form->title).'_'.date('Y-m-d').'.'.$format;

        $writerType = $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX;

        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\EvaluationResultExport($form->id), $filename, $writerType);
    }

    public function getCurriculumData(Request $request)
    {
        $request->validate([
            'academic_year_id' => 'required',
            'semester_id' => 'required',
            'major_degree_level_id' => 'required',
            'year_level' => 'required',
            'study_shift_id' => 'nullable',
            'generations_id' => 'nullable',
        ]);

        $query = Curriculum::where([
            'academic_year_id' => $request->academic_year_id,
            'semester_id' => $request->semester_id,
            'major_degree_level_id' => $request->major_degree_level_id,
            'year_level' => $request->year_level,
        ]);

        if ($request->study_shift_id) {
            $query->where('shift_id', $request->study_shift_id);
        }
        if ($request->generations_id) {
            $query->where('generation_id', $request->generations_id);
        }

        $curriculums = $query->pluck('id');

        $subjects = CurriculumSubject::whereIn('curriculum_id', $curriculums)
            ->with(['subject', 'teacher.userInformation'])
            ->get()
            ->map(fn ($cs) => [
                'id' => $cs->subject_id,
                'name' => $cs->subject->name ?? 'Unknown Subject',
                'teacher_id' => $cs->teacher_id,
                'teacher_name' => $cs->teacher->userInformation->full_name ?? ($cs->teacher->code ?? null),
            ]);

        // Count students in this curriculum branch
        $studentCount = Student::query()
            ->whereHas('enrollments.curriculum', function ($q) use ($request) {
                $q->where('academic_year_id', $request->academic_year_id)
                    ->where('semester_id', $request->semester_id)
                    ->where('major_degree_level_id', $request->major_degree_level_id)
                    ->where('year_level', $request->year_level);

                if ($request->study_shift_id) {
                    $q->where('shift_id', $request->study_shift_id);
                }
                if ($request->generations_id) {
                    $q->where('generation_id', $request->generations_id);
                }
            })->count();

        return response()->json([
            'subjects' => $subjects,
            'student_count' => $studentCount,
        ]);
    }

    public function deleteByAcademicYear(Request $request, $academicYearId)
    {
        $academicYear = AcademicYear::findOrFail($academicYearId);

        // 1. ពិនិត្យ និងអនុវត្ត Faculty Filter ដូចទៅនឹងមុខងារ Auto Create
        $user = auth()->user();
        $facultyId = null;

        if ($user && ! $user->can('system.users.bypass_faculty_filter') && $user->faculty_id) {
            $facultyId = $user->faculty_id;
        }

        // 2. បង្កើត Query ទាញយក Form
        $query = EvaluationForm::where('academic_year_id', $academicYearId);

        // ប្រសិនបើជាបុគ្គលិក Faculty ធម្មតា ឱ្យលុបបានតែ Form ណាដែលជារបស់ Major ក្នុង Faculty គាត់ប៉ុណ្ណោះ
        // បើមិនមែនជា Admin ទេ ត្រូវ Filter យកតែ Curriculum ណាដែលស្ថិតក្នុង Faculty របស់គាត់
        if ($facultyId) {
            $query->whereHas('majorDegreeLevel.major.department', function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId);
            });
        }
        $forms = $query->get();

        if ($forms->isEmpty()) {
            return back()->with('warning', 'មិនមានទម្រង់វាយតម្លៃណាមួយសម្រាប់ឆ្នាំសិក្សានេះ (ឬក្នុងមហាវិទ្យាល័យរបស់អ្នក) ឡើយ។');
        }

        $count = $forms->count();

        // 3. ដំណើរការលុបក្នុង Transaction
        DB::transaction(function () use ($forms) {
            foreach ($forms as $form) {
                // Detach Pivot Tables (តារាង Criteria និង Teachers)
                $form->teachers()->detach();
                $form->criteria()->detach();

                // ហៅ ->delete() ផ្ទាល់លើ Model Instance ដើម្បីឱ្យវាដាស់ booted() event ទៅលុប evaluations និង scores ទាំងអស់
                $form->delete();
            }
        });

        return back()->with('success', "បានលុបទម្រង់វាយតម្លៃចំនួន {$count} ទម្រង់ សម្រាប់ឆ្នាំសិក្សា '{$academicYear->name}' ដោយជោគជ័យ!");
    }

    public function notifyStudents(Request $request, EvaluationForm $form)
    {
        // Require specific permission or just create permission
        if (! auth()->user()->can('evaluations.evaluationforms.create')) {
            abort(403, 'Unauthorized action.');
        }

        // Anti-spam: check if notification for this form was already sent within the last 30 minutes
        $encodedId = base64_encode((string) $form->id);
        $formUrl = '/evaluation/f/'.$encodedId;

        // $recentNotification = \App\Models\Notification\Notification::where('url', $formUrl)
        //     ->where('created_at', '>=', now()->subMinutes(30))
        //     ->first();

        // if ($recentNotification) {
        //     $sentAt = $recentNotification->created_at->format('H:i');
        //     return back()->with('warning', "ការជូនដំណឹងសម្រាប់ទម្រង់នេះត្រូវបានផ្ញើរួចហើយនៅម៉ោង {$sentAt}។ សូមរង់ចាំ 30 នាទីមុននឹងផ្ញើម្តងទៀត។ (Already sent at {$sentAt}. Please wait 30 minutes before sending again.)");
        // }

        // Get the curriculum matching the form's criteria
        $curriculum = Curriculum::where([
            'academic_year_id' => $form->academic_year_id,
            'semester_id' => $form->semester_id,
            'major_degree_level_id' => $form->major_degree_level_id,
            'shift_id' => $form->study_shift_id,
            'year_level' => $form->year_level,
            'generation_id' => $form->generations_id,
        ])->first();

        if (! $curriculum) {
            return back()->with('error', 'រកមិនឃើញកម្មវិធីសិក្សាសម្រាប់ទម្រង់នេះទេ។ (Curriculum not found)');
        }

        // Fetch all submitted hashes for this form to compare
        $allHashes = Evaluation::where('form_id', $form->id)
            ->pluck('hashed_student_token')
            ->toArray();

        $enrolledStudents = $curriculum->enrollments()
            ->with(['student.userInformation.telegramChat'])
            ->get();

        $usersToNotify = [];

        foreach ($enrolledStudents as $enrollment) {
            $student = $enrollment->student;
            if (! $student) {
                continue;
            }

            $userId = $student->userInformation?->user_id ?? $student->id;
            if (! $userId) {
                continue;
            }

            $hasEvaluated = false;
            foreach ($form->teachers as $teacher) {
                $expectedToken = Evaluation::generate_hash(
                    $userId,
                    $teacher->id,
                    $form->id,
                    $form->academic_year_id
                );

                if (in_array($expectedToken, $allHashes)) {
                    $hasEvaluated = true;
                    break;
                }
            }

            // If the student hasn't evaluated yet, add them to list
            if (! $hasEvaluated) {
                $user = \App\Models\User::find($userId);
                if ($user) {
                    $usersToNotify[] = $user;
                }
            }
        }

        $notifiedCount = count($usersToNotify);

        $telegramCount = 0;
        $telegramChat = $curriculum->telegramChat;

        if ($telegramChat && $telegramChat->chat_id) {
            // Send Telegram message to the Curriculum's Telegram Group
            $fullUrl = config('app.url').$formUrl;

            try {
                $telegramMessage = "📋 <b>សូមចូលរួមវាយតម្លៃ</b>\n\n"
                    ."📝 {$form->title}\n\n"
                    ."🔗 <a href=\"{$fullUrl}\">ចុចទីនេះដើម្បីវាយតម្លៃ (Click here to evaluate)</a>";

                \App\Services\Notification\TelegramService::sendMessage(
                    $telegramMessage,
                    $telegramChat->chat_id,
                    [
                        'reply_markup' => json_encode([
                            'inline_keyboard' => [[
                                ['text' => '📝 វាយតម្លៃឥឡូវ (Evaluate Now)', 'url' => $fullUrl],
                            ]],
                        ]),
                    ]
                );
                $telegramCount = 1;
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning('Telegram send failed for curriculum group: '.$e->getMessage());

                return back()->with('warning', "រកឃើញសិស្ស {$notifiedCount} នាក់! ប៉ុន្តែមានបញ្ហាក្នុងការផ្ញើសារទៅកាន់ Telegram Group: ".$e->getMessage());
            }
        } else {
            if ($notifiedCount > 0) {
                return back()->with('warning', "រកឃើញសិស្ស {$notifiedCount} នាក់ដែលត្រូវវាយតម្លៃ! ប៉ុន្តែកម្មវិធីសិក្សា (Curriculum) នេះមិនទាន់ភ្ជាប់ Telegram Group ទេ។ (Notified {$notifiedCount} students, but no Telegram Group is linked)");
            }
        }

        $telegramMsg = ($telegramCount > 0) ? ' | បានផ្ញើសារចូល Group Telegram រួចរាល់' : '';

        return back()->with('success', "រកឃើញសិស្ស {$notifiedCount} នាក់ដែលត្រូវវាយតម្លៃ!{$telegramMsg}");
    }

    public function toggleStatus(EvaluationForm $form)
    {
        $form->update(['is_active' => ! $form->is_active]);

        return back()->with('success', 'ស្ថានភាពទម្រង់ត្រូវបានធ្វើបច្ចុប្បន្នភាពដោយជោគជ័យ! (Form status updated successfully!)');
    }

    public function toggleLogin(EvaluationForm $form)
    {
        $form->update(['requires_login' => ! $form->requires_login]);

        return back()->with('success', 'ការកំណត់ការចូលគណនីត្រូវបានធ្វើបច្ចុប្បន្នភាព! (Login requirement updated successfully!)');
    }
}
