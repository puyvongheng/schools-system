<?php

namespace App\Http\Controllers\Educational\structure\Curriculum;

use App\Exports\CurriculumsExport;
use App\Exports\CurriculumsTemplateExport;
use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Timetable\StudyShift;
use App\Traits\HasAcademicPeriodFilters;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class CurriculumController extends Controller implements HasMiddleware
{
    use HasAcademicPeriodFilters;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.curriculums.view', only: ['index', 'show', 'getJson', 'pdf', 'zip', 'excel', 'exportTemplate']),
            new Middleware('permission:academic.curriculums.create', only: ['store', 'bulkStore', 'clone', 'import', 'importPreview', 'importCheck', 'importFinal']),
            new Middleware('permission:academic.curriculums.edit', only: ['update', 'toggleStatus']),
            new Middleware('permission:academic.curriculums.delete', only: ['destroy', 'batchDestroy']),
        ];
    }

    public function index(Request $request)
    {
        $request = $this->setDefaultAcademicPeriodFilters($request);
        $majors = Major::getCachedList();
        $academicYears = AcademicYear::getCachedList();
        $academicYearIdToUse = $request->academic_year_id ?? ($academicYears->isNotEmpty() ? $academicYears->last()->id : null);
        $semesters = Semester::getCachedList($academicYearIdToUse);
        $studyShifts = StudyShift::getCachedList();
        $majorDegreeLevels = MajorDegreeLevel::getCachedList();

        // null = "show all" — do NOT auto-select the first major
        $selectedMajorId = $request->major_id ? (int) $request->major_id : null;

        $showSubjectsDetails = $request->boolean('subjects_show_details');
        $showEnrollmentDetails = $request->boolean('enrollment_show_details');
        $showScholarshipDetails = $request->boolean('scholarship_show_details');
        $showTimetableDetails = $request->boolean('timetable_show_details');

        $withRelations = [
            'majorDegreeLevel.major',
            'majorDegreeLevel.degreeLevel',
            'academicYear',
            'studyShift',
            'semester',
            'generation',
        ];

        if ($showSubjectsDetails) {
            $withRelations[] = 'subjects';
        }

        $query = Curriculum::with($withRelations);

        if ($showEnrollmentDetails) {
            $query->withCount('enrollments');
        }

        if ($showScholarshipDetails) {
            // Count students who have a discount in their registration
            $query->withCount([
                'enrollments as scholarship_students_count' => function ($q) {
                    $q->whereHas('registration', function ($q) {
                        $q->where('discount_amount', '>', 0);
                    });
                },
            ]);

        }

        // Filter by Faculty
        if ($request->faculty_id) {
            $query->whereHas('majorDegreeLevel.major.department', function ($q) use ($request) {
                $q->where('faculty_id', $request->faculty_id);
            });
        }

        // Filter by Department
        if ($request->department_id) {
            $query->whereHas('majorDegreeLevel.major', function ($q) use ($request) {
                $q->where('department_id', $request->department_id);
            });
        }

        // Only filter by major when one is explicitly chosen
        if ($selectedMajorId) {
            $query->whereHas('majorDegreeLevel', function ($q) use ($selectedMajorId) {
                $q->where('major_id', $selectedMajorId);
            });
        }

        // Filter by specific degree-level when provided; otherwise skip auto-narrowing
        if ($request->major_degree_level_id) {
            $query->where('major_degree_level_id', $request->major_degree_level_id);
        }

        // Apply remaining filters (academic year, year level, semester, shift)
        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        } else {
            // Default to most recent academic year to keep results manageable
            if ($academicYears->isNotEmpty()) {
                $query->where('academic_year_id', $academicYears->last()->id);
            }
        }

        if ($request->year_level) {
            $query->where('year_level', $request->year_level);
        }

        if ($request->semester_id) {
            $query->where('semester_id', $request->semester_id);
        }

        if ($request->generation_id) {
            $query->where('generation_id', $request->generation_id);
        }

        if ($request->shift_id) {
            $query->where('shift_id', $request->shift_id);
        }

        $curriculums = $query->latest()->get();

        // ─── Compute shared classes (រៀនជាមួយគ្នា) and foundation year (ថ្នាក់មូលដ្ឋាន) ───
        // Load subjects and pivot relationships to perform the grouping comparison
        $curriculums->load(['subjects']);

        // Group by academic_year_id, semester_id, generation_id, year_level, shift_id
        $grouped = $curriculums->groupBy(function ($cur) {
            return "{$cur->academic_year_id}_{$cur->semester_id}_{$cur->generation_id}_{$cur->year_level}_{$cur->shift_id}";
        });

        foreach ($grouped as $groupCurriculums) {
            if ($groupCurriculums->count() > 1) {
                // Compute signature for each curriculum in the group
                $signatures = [];
                foreach ($groupCurriculums as $cur) {
                    $subList = $cur->subjects->map(function ($sub) {
                        return $sub->id.'_'.($sub->pivot->teacher_id ?? 'null');
                    })->sort()->values()->all();

                    $signatures[$cur->id] = implode('|', $subList);
                }

                // Identify curriculums that share the exact same subjects/teachers
                foreach ($groupCurriculums as $cur) {
                    $sig = $signatures[$cur->id];
                    if (empty($sig)) {
                        continue;
                    }

                    $others = $groupCurriculums->filter(function ($oc) use ($cur, $signatures, $sig) {
                        return $oc->id !== $cur->id && $signatures[$oc->id] === $sig;
                    });

                    if ($others->isNotEmpty()) {
                        $cur->shared_majors = $others->map(function ($oc) {
                            return $oc->majorDegreeLevel?->major?->name ?? $oc->name;
                        })->unique()->values()->all();
                    }
                }
            }
        }

        // Hide subjects relation from the payload if the user didn't request details
        if (! $showSubjectsDetails) {
            $curriculums->makeHidden('subjects');
        } else {
            // Batch load teacher relationship on all subject pivots to avoid O(N) queries
            $pivots = $curriculums->flatMap->subjects->map->pivot;
            if ($pivots->isNotEmpty()) {
                $pivots->first()->newCollection($pivots->all())->load('teacher.userInformation');
            }
        }

        // Load ALL subjects so the frontend AddSubjectsModal can search the entire pool
        $subjects = \App\Models\Educational\Structure\Subject::getCachedList();

        $teachers = Cache::remember('teachers_list_with_info', 60, function () {
            return \App\Models\Educational\Teacher\Teacher::with(['userInformation', 'subjects'])->get();
        });

        $filters = $request->only([
            'faculty_id',
            'department_id',
            'major_id',
            'academic_year_id',
            'year_level',
            'semester_id',
            'shift_id',
            'major_degree_level_id',
            'generation_id',
            'subjects_show_details',
            'tuition_fees_show_details',
            'enrollment_show_details',
            'scholarship_show_details',
            'timetable_show_details',
            'per_page',
        ]);

        // Keep selected major_id as-is (null = show all)
        $filters['major_id'] = $selectedMajorId;
        // Reflect the academic year that was actually applied
        if (! isset($filters['academic_year_id']) && $academicYears->isNotEmpty()) {
            $filters['academic_year_id'] = $academicYears->last()->id;
        }

        // Load recent activity logs
        $activities = [];
        if (\Illuminate\Support\Facades\Auth::user()?->can('system.activitylogs.view')) {
            $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'curriculum')
                ->with('causer')
                ->latest()
                ->take(10)
                ->get()
                ->map(fn ($a) => [
                    'id' => $a->id,
                    'description' => $a->description,
                    'event' => $a->event,
                    // 👇 user info (causer)
                    'causer_id' => $a->causer_id,
                    'causer_type' => class_basename($a->causer_type),
                    'causer_name' => $a->causer ? ($a->causer->userInformation?->full_name ?? $a->causer->name) : 'System',
                    'causer_avatar' => $a->causer?->userInformation?->avatar,

                    'subject_id' => $a->subject_id,
                    'properties' => $a->properties,
                    'created_at' => $a->created_at?->format('d/m/Y H:i'),
                ]);
        }

        // Timetable entries for the current curriculums
        $timetableEntries = \App\Models\Educational\Timetable\Timetable::whereIn('academic_year_id', $curriculums->pluck('academic_year_id')->unique())
            ->whereIn('semester_id', $curriculums->pluck('semester_id')->unique())
            ->whereIn('shift_id', $curriculums->pluck('shift_id')->unique())
            ->whereIn('major_degree_level_id', $curriculums->pluck('major_degree_level_id')->unique())
            ->whereIn('year_level', $curriculums->pluck('year_level')->unique())
            ->get(['id', 'subject_id', 'teacher_id', 'academic_year_id', 'semester_id', 'major_degree_level_id', 'shift_id', 'year_level']);

        // Fetch matching TuitionFees for the curriculums
        $tuitionFees = collect();

        $curriculums->each(function ($cur) use ($tuitionFees, $timetableEntries, $showTimetableDetails) {
            $fee = $tuitionFees->where('academic_year_id', $cur->academic_year_id)
                ->where('major_degree_level_id', $cur->major_degree_level_id)
                ->where('year_level', $cur->year_level)
                ->first();
            $cur->tuition_fee_amount = $fee ? $fee->fee_amount : null;
            $cur->tuition_fee_id = $fee ? $fee->id : null;

            if ($showTimetableDetails) {
                $cur->has_timetable = $timetableEntries->where('academic_year_id', $cur->academic_year_id)
                    ->where('semester_id', $cur->semester_id)
                    ->where('shift_id', $cur->shift_id)
                    ->where('major_degree_level_id', $cur->major_degree_level_id)
                    ->where('year_level', $cur->year_level)
                    ->isNotEmpty();
            }
        });

        $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $perPage = (int) $request->input('per_page', 20);
        $currentItems = $curriculums->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $paginatedCurriculums = new \Illuminate\Pagination\LengthAwarePaginator(
            $currentItems,
            $curriculums->count(),
            $perPage,
            $currentPage,
            ['path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath()]
        );
        $paginatedCurriculums->appends($request->all());

        try {
            return Inertia::render('Educational/Curriculum/Index', [
                'majors' => $majors,
                'departments' => \App\Models\Educational\Structure\Department::getCachedList(),
                'academicYears' => $academicYears,
                'studyShifts' => $studyShifts,
                'semesters' => $semesters,
                'majorDegreeLevels' => $majorDegreeLevels,
                'selectedMajorId' => $selectedMajorId ? (int) $selectedMajorId : null,
                'curriculums' => $paginatedCurriculums,
                'subjects' => $subjects,
                'faculties' => \App\Models\Educational\Structure\Faculty::getCachedList(),
                'filters' => $filters,
                'activities' => $activities,
                'teachers' => $teachers,
                'timetableEntries' => $timetableEntries,
            ]);
        } catch (\Exception $e) {

            Log::error('Error loading curriculum index: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }

    }

    public function show(Curriculum $curriculum)
    {
        $getCurriculum = function () use ($curriculum) {
            $curriculum->load([
                'subjects',
                'majorDegreeLevel.major',
                'majorDegreeLevel.degreeLevel',
                'academicYear',
                'studyShift',
                'semester',
                'generation',
            ]);

            // Load teachers assigned to this curriculum's subjects
            $pivots = $curriculum->subjects->map->pivot;
            if ($pivots->isNotEmpty()) {
                $pivots->first()->newCollection($pivots->all())->load('teacher.userInformation');
            }

            // Timetable entries for this curriculum
            $timetableEntries = \App\Models\Educational\Timetable\Timetable::where([
                'academic_year_id' => $curriculum->academic_year_id,
                'semester_id' => $curriculum->semester_id,
                'shift_id' => $curriculum->shift_id,
                'major_degree_level_id' => $curriculum->major_degree_level_id,
                'year_level' => $curriculum->year_level,
            ])->get(['id', 'subject_id', 'teacher_id']);

            // Attach statistics to subjects
            $curriculum->subjects->each(function ($subject) use ($curriculum, $timetableEntries) {
                $subject->attendance_count = 0;

                $scoreCount = \App\Models\Educational\Score\Score::where('subject_id', $subject->id)
                    ->whereHas('studentEnrollment', function ($q) use ($curriculum) {
                        $q->where('curriculum_id', $curriculum->id);
                    })
                    ->distinct('student_enrollment_id')
                    ->count('student_enrollment_id');

                $subject->score_count = $scoreCount;
                $subject->has_timetable = $timetableEntries->contains('subject_id', $subject->id);
            });

            return $curriculum;
        };

        $getStudents = function () use ($curriculum) {
            return \App\Models\Educational\Student\Student::whereHas('enrollments', function ($q) use ($curriculum) {
                $q->where('curriculum_id', $curriculum->id);
            })->with('userInformation')->get();
        };

        $getTeachers = function () {
            return \App\Models\Educational\Teacher\Teacher::with(['userInformation', 'subjects'])->get();
        };

        $getAllSubjects = function () {
            return \App\Models\Educational\Structure\Subject::getCachedList();
        };

        $getTimetableEntries = function () use ($curriculum) {
            return \App\Models\Educational\Timetable\Timetable::where([
                'academic_year_id' => $curriculum->academic_year_id,
                'semester_id' => $curriculum->semester_id,
                'shift_id' => $curriculum->shift_id,
                'major_degree_level_id' => $curriculum->major_degree_level_id,
                'year_level' => $curriculum->year_level,
            ])->get(['id', 'subject_id', 'teacher_id']);
        };

        // Common filter string for links (aligned with TimetableController expectations)
        $commonFilters = "academic_years_id={$curriculum->academic_year_id}&generation_id={$curriculum->generation_id}&semester_id={$curriculum->semester_id}&shift_id={$curriculum->shift_id}&major_degree_level_id={$curriculum->major_degree_level_id}&year_level={$curriculum->year_level}&show_all_time_slots=false&show_details=false&show_shared=false";

        try {
            return Inertia::render('Educational/Curriculum/Show', [
                'curriculum' => Inertia::defer($getCurriculum),
                'students' => Inertia::defer($getStudents),
                'teachers' => Inertia::defer($getTeachers),
                'allSubjects' => Inertia::defer($getAllSubjects),
                'faculties' => \App\Models\Educational\Structure\Faculty::getCachedList(),
                'timetableEntries' => Inertia::defer($getTimetableEntries),
                'commonFilters' => $commonFilters,
            ]);
        } catch (\Exception $e) {

            Log::error('Error showing curriculum details: '.$e->getMessage(), ['curriculum_id' => $curriculum->id]);

            return back()->with('error', 'មានបញ្ហាក្នុងការបង្ហាញទិន្នន័យ ❌');
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'major_id' => 'required|exists:majors,id',
            'major_degree_level_id' => 'nullable|exists:major_degree_levels,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'semester_id' => 'nullable|exists:academic_semesters,id',
            'shift_id' => 'nullable|exists:academic_study_shifts,id',
            'year_level' => 'required|integer|min:1|max:4',
            'name' => 'nullable|string|max:255',
            'max_students' => 'nullable|integer|min:0',
            'group' => 'nullable|max:255',
            'generation_id' => 'nullable|exists:academic_years,id',
        ]);

        try {
            $mdl_id = $validated['major_degree_level_id'];

            if (! $mdl_id) {
                $mdl = MajorDegreeLevel::where('major_id', $request->major_id)->first();
                if (! $mdl) {
                    return back()->with('error', 'មិនរកឃើញការកំណត់សម្រាប់ជំនាញ និងកម្រិតសិក្សានេះទេ ❌');
                }
                $mdl_id = $mdl->id;
            }

            $semester = \App\Models\Educational\Calendar\Semester::find($request->semester_id);

            // ទិន័យមិនអាចស្តួន
            $existingCurriculum = Curriculum::where('major_degree_level_id', $mdl_id)
                ->where('academic_year_id', $request->academic_year_id)
                ->where('semester_id', $request->semester_id)
                ->where('shift_id', $request->shift_id)
                ->where('year_level', $request->year_level)
                ->where('generation_id', $request->generation_id)
                ->first();

            if ($existingCurriculum) {
                return back()->with('error', 'កម្មវិធីសិក្សានេះមានរួចហើយ ⚠️');
            }

            $data = [
                'major_degree_level_id' => $mdl_id,
                'academic_year_id' => $request->academic_year_id,
                'semester_id' => $request->semester_id,
                'shift_id' => $request->shift_id,
                'year_level' => $request->year_level,
                'name' => $request->name ?? "Year {$request->year_level} - ".($semester?->name ?? 'New Block'),
                'max_students' => $request->max_students,
                'group' => $request->group,
                'generation_id' => $request->generation_id,
            ];

            Curriculum::create($data);

            return back()->with('success', 'កម្មវិធីសិក្សាត្រូវបានបង្កើតដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to store curriculum: '.$e->getMessage(), ['request' => $request->all()]);

            return back()->with('error', 'បរាជ័យក្នុងការបង្កើតកម្មវិធីសិក្សា ❌');
        }
    }

    public function update(Request $request, Curriculum $curriculum)
    {
        try {
            $validated = $request->validate([
                'academic_year_id' => 'nullable|exists:academic_years,id',
                'semester_id' => 'nullable|exists:academic_semesters,id',
                'shift_id' => 'nullable|exists:academic_study_shifts,id',
                'year_level' => 'sometimes|required|integer|min:1|max:6',
                'name' => 'nullable|string|max:255',
                'is_active' => 'boolean',
                'max_students' => 'nullable|integer|min:0',
                'group' => 'nullable|max:255',
                'generation_id' => 'nullable|exists:academic_years,id',
            ]);

            $curriculum->update($validated);

            return back()->with('success', 'កម្មវិធីសិក្សាត្រូវបានធ្វើបច្ចុប្បន្នភាពដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Curriculum update error: '.$e->getMessage(), [
                'curriculum_id' => $curriculum->id,
                'request_data' => $request->all(),
            ]);

            return back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌');
        }
    }

    public function toggleStatus(Curriculum $curriculum)
    {
        try {
            $curriculum->update([
                'is_active' => ! $curriculum->is_active,
            ]);

            return back()->with('success', 'ស្ថានភាពត្រូវបានផ្លាស់ប្តូរដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to toggle curriculum status: '.$e->getMessage(), ['curriculum_id' => $curriculum->id]);

            return back()->with('error', 'បរាជ័យក្នុងការផ្លាស់ប្តូរស្ថានភាព ❌');
        }
    }

    public function destroy(Curriculum $curriculum)
    {
        try {
            $curriculum->delete();

            return back()->with('success', 'កម្មវិធីសិក្សាត្រូវបានលុបដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to delete curriculum: '.$e->getMessage(), ['curriculum_id' => $curriculum->id]);

            return back()->with('error', 'បរាជ័យក្នុងការលុបកម្មវិធីសិក្សា ❌');
        }
    }

    public function batchDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:curriculums,id',
        ]);

        try {
            Curriculum::whereIn('id', $validated['ids'])->delete();

            return back()->with('success', 'បានលុបកម្មវិធីសិក្សាដែលបានជ្រើសរើសដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to batch delete curriculums: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការលុបកម្មវិធីសិក្សា ❌');
        }
    }

    /**
     * Clone/Duplicate an existing curriculum (with all its subjects).
     */
    public function clone(Request $request, Curriculum $curriculum)
    {
        $request->validate([
            'year_level' => 'nullable|integer|min:1|max:6',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'semester_id' => 'nullable|exists:academic_semesters,id',
            'shift_id' => 'nullable|exists:academic_study_shifts,id',
            'name' => 'nullable|string|max:255',
            'copy_subjects' => 'nullable|boolean',
            'max_students' => 'nullable|integer|min:0',
            'group' => 'nullable|max:255',
            'generation_id' => 'nullable|exists:academic_years,id',
        ]);

        try {
            DB::transaction(function () use ($request, $curriculum) {
                $newCurriculum = $curriculum->replicate();

                // Apply user-provided overrides (fall back to source values)
                $newCurriculum->year_level = $request->input('year_level', $curriculum->year_level);
                $newCurriculum->academic_year_id = $request->input('academic_year_id', $curriculum->academic_year_id);
                $newCurriculum->semester_id = $request->input('semester_id', $curriculum->semester_id);
                $newCurriculum->shift_id = $request->input('shift_id', $curriculum->shift_id);
                $newCurriculum->name = $request->input('name')
                    ?: ($curriculum->name.' (Copy)');
                $newCurriculum->max_students = $request->input('max_students', $curriculum->max_students);
                $newCurriculum->group = $request->input('group', $curriculum->group);
                $newCurriculum->generation_id = $request->input('generation_id', $curriculum->generation_id);
                $newCurriculum->is_active = false;
                $newCurriculum->save();

                // Copy subjects only when requested
                if ($request->boolean('copy_subjects', true)) {
                    foreach ($curriculum->subjects as $subject) {
                        $newCurriculum->subjects()->attach($subject->id, [
                            'is_required' => $subject->pivot->is_required,
                            'order' => $subject->pivot->order,
                        ]);
                    }
                }
            });

            return back()->with('success', 'កម្មវិធីសិក្សាត្រូវបានចម្លងដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to clone curriculum: '.$e->getMessage(), ['curriculum_id' => $curriculum->id]);

            return back()->with('error', 'បរាជ័យក្នុងការចម្លងកម្មវិធីសិក្សា ❌');
        }
    }

    /**
     * Bulk Insert: create multiple curriculum blocks in one request.
     * Payload: { items: [{ major_degree_level_id, academic_year_id, semester_id, shift_id, year_level, name }] }
     */
    public function bulkStore(Request $request)
    {
        $request->validate([
            'major_id' => 'required|exists:majors,id',
            'items' => 'required|array|min:1',
            'items.*.year_level' => 'required|integer|min:1|max:6',
            'items.*.semester_id' => 'nullable|exists:academic_semesters,id',
            'items.*.shift_id' => 'nullable|exists:academic_study_shifts,id',
            'items.*.academic_year_id' => 'nullable|exists:academic_years,id',
            'items.*.major_degree_level_id' => 'nullable|exists:major_degree_levels,id',
            'items.*.name' => 'nullable|string|max:255',
            'items.*.max_students' => 'nullable|integer|min:0',
            'items.*.group' => 'nullable|max:255',
            'items.*.generation_id' => 'nullable|exists:academic_years,id',
        ]);

        try {
            $created = 0;
            $skipped = 0;
            $defaultMdl = MajorDegreeLevel::where('major_id', $request->major_id)->first();

            DB::transaction(function () use ($request, $defaultMdl, &$created, &$skipped) {
                foreach ($request->items as $item) {
                    $mdl_id = $item['major_degree_level_id'] ?? $defaultMdl?->id;
                    if (! $mdl_id) {
                        $skipped++;

                        continue;
                    }
                    $exists = Curriculum::where('major_degree_level_id', $mdl_id)
                        ->where('academic_year_id', $item['academic_year_id'] ?? null)
                        ->where('semester_id', $item['semester_id'] ?? null)
                        ->where('shift_id', $item['shift_id'] ?? null)
                        ->where('year_level', $item['year_level'])
                        ->where('generation_id', $item['generation_id'] ?? null)
                        ->exists();

                    if ($exists) {
                        $skipped++;

                        continue;
                    }

                    $semester = \App\Models\Educational\Calendar\Semester::find($item['semester_id'] ?? null);
                    Curriculum::create([
                        'major_degree_level_id' => $mdl_id,
                        'academic_year_id' => $item['academic_year_id'] ?? null,
                        'semester_id' => $item['semester_id'] ?? null,
                        'shift_id' => $item['shift_id'] ?? null,
                        'year_level' => $item['year_level'],
                        'name' => $item['name'] ?? "Year {$item['year_level']} - ".($semester?->name ?? 'Block'),
                        'max_students' => $item['max_students'] ?? null,
                        'group' => $item['group'] ?? null,
                        'generation_id' => $item['generation_id'] ?? null,
                    ]);
                    $created++;
                }
            });

            return back()->with('success', "បានបង្កើតចំនួន {$created} និងរំលងចំនួន {$skipped} ដែលមានរួចហើយ ✅");
        } catch (\Exception $e) {
            Log::error('Bulk curriculum storage failed: '.$e->getMessage(), ['request' => $request->all()]);

            return back()->with('error', 'បរាជ័យក្នុងការបង្កើតកម្មវិធីសិក្សាជាសមូហភាព ❌');
        }
    }

    /**
     * Return curriculums as JSON (used by /educational/curriculums/json route).
     */
    public function pdf(Request $request)
    {
        try {
            $data = $this->prepareExportData($request);

            return $this->generatePdfContent($data, 'curriculum_report.pdf', 'I');
        } catch (\Exception $e) {
            Log::error('Failed to generate curriculum PDF: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការទាញយក PDF ❌');
        }
    }

    public function zip(Request $request)
    {
        try {
            if (! class_exists('ZipArchive')) {
                return back()->with('error', 'មុខងារនេះតម្រូវឱ្យបើក PHP Zip Extension។ សូមបើក php.ini រួចដកសញ្ញា (;) ចេញពី extension=zip ហើយ Restart Server បន្ទាប់មកសាកល្បងម្ដងទៀត។ (The ZipArchive class is missing. Please enable the "zip" extension in your php.ini file.)');
            }

            $request->merge(['report_type' => 'year']); // Force grouping by year
            $data = $this->prepareExportData($request);

            $groupedData = $data['curriculums']->groupBy(fn ($c) => $c->academicYear->name ?? 'Other');

            $zip = new \ZipArchive;
            $zipFileName = 'curriculums_'.now()->format('Ymd_His').'.zip';
            $zipPath = storage_path('app/public/'.$zipFileName);

            if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
                return back()->with('error', 'Could not create ZIP file.');
            }

            foreach ($groupedData as $yearName => $items) {
                $pdfData = $data;
                $pdfData['curriculums'] = $items;
                $pdfData['groupedData'] = null; // Flat list for individual files
                $pdfData['reportType'] = 'current';
                $pdfData['academicYear'] = $items->first()->academicYear;

                $pdfContent = $this->generatePdfContent($pdfData, '', 'S');
                $zip->addFromString("ឆ្នាំសិក្សា {$yearName}.pdf", $pdfContent);
            }

            $zip->close();

            return response()->download($zipPath)->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            Log::error('Failed to generate curriculum ZIP: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការទាញយក ZIP ❌');
        }
    }

    private function generatePdfContent($data, $filename = 'document.pdf', $outputMode = 'I')
    {
        $html = view('Educational.pdf.curriculums', $data)->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_top' => 15,
            'margin_bottom' => 15,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => [
                    'R' => 'KhmerOSbattambang.ttf',
                    'useOTL' => 0xFF,
                ],
                'muol' => [
                    'R' => 'KHMMOOL.TTF',
                    'useOTL' => 0xFF,
                ],
            ],
        ]);

        $mpdf->WriteHTML($html);

        return $mpdf->Output($filename, $outputMode);
    }

    public function excel(Request $request)
    {
        try {
            $data = $this->prepareExportData($request);
            $html = view('Educational.pdf.curriculums', $data)->render();

            $filename = 'curriculums_'.now()->format('Ymd_His').'.xls';

            return response("\xEF\xBB\xBF".$html)
                ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
                ->header('Content-Disposition', "attachment; filename=\"$filename\"")
                ->header('Cache-Control', 'max-age=0');
        } catch (\Exception $e) {
            Log::error('Failed to generate curriculum Excel: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការទាញយក Excel ❌');
        }
    }

    /**
     * Download a blank two-sheet Excel template for the Curriculum import wizard.
     * Sheet 1 → Curriculums (class blocks)
     * Sheet 2 → Subjects & Teachers (linked by Class Name)
     */
    public function exportTemplate()
    {
        try {
            $filename = 'curriculum_import_template_'.now()->format('Ymd').'.xlsx';

            return \Maatwebsite\Excel\Facades\Excel::download(
                new CurriculumsTemplateExport,
                $filename
            );
        } catch (\Exception $e) {
            Log::error('Failed to generate curriculum template: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការទាញយក Template ❌');
        }
    }

    /**
     * Export current curriculum data as a proper XLSX (maatwebsite/excel).
     * The file has the SAME two-sheet structure as the import template:
     *   Sheet 1 "Curriculums"       — one row per curriculum block
     *   Sheet 2 "Subjects & Teachers" — one row per subject per curriculum
     *
     * Column headings are identical to what the importer expects so the
     * downloaded file can be edited and re-uploaded as an import file.
     */
    public function exportData(Request $request)
    {
        try {
            $filters = $request->only([
                'academic_year_id',
                'major_degree_level_id',
                'major_id',
                'semester_id',
                'shift_id',
                'year_level',
                'generation_id',
            ]);

            $filename = 'curriculums_data_'.now()->format('Ymd_His').'.xlsx';

            return \Maatwebsite\Excel\Facades\Excel::download(
                new CurriculumsExport($filters),
                $filename
            );
        } catch (\Exception $e) {
            Log::error('Failed to export curriculum data: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការទាញយក Excel ❌');
        }
    }

    private function prepareExportData(Request $request)
    {
        $reportType = $request->input('report_type', 'current');

        $query = Curriculum::with([
            'subjects',
            'majorDegreeLevel.major',
            'majorDegreeLevel.degreeLevel',
            'academicYear',
            'studyShift',
            'semester',
            'generation',
        ]);

        // If specific report types are requested, we might broaden the query
        if ($reportType === 'current') {
            if ($request->major_id) {
                $query->whereHas('majorDegreeLevel', fn ($q) => $q->where('major_id', $request->major_id));
            }
            if ($request->academic_year_id) {
                $query->where('academic_year_id', $request->academic_year_id);
            }
        } elseif ($reportType === 'major') {
            // If report by major, and no major selected, we get all active curricula
            if ($request->major_id) {
                $query->whereHas('majorDegreeLevel', fn ($q) => $q->where('major_id', $request->major_id));
            }
        } elseif ($reportType === 'year') {
            if ($request->academic_year_id) {
                $query->where('academic_year_id', $request->academic_year_id);
            }
        }

        // Apply remaining active filters
        if ($request->major_degree_level_id) {
            $query->where('major_degree_level_id', $request->major_degree_level_id);
        }
        if ($request->year_level) {
            $query->where('year_level', $request->year_level);
        }
        if ($request->semester_id) {
            $query->where('semester_id', $request->semester_id);
        }
        if ($request->shift_id) {
            $query->where('shift_id', $request->shift_id);
        }

        $curriculums = $query->latest()->get();

        if ($reportType === 'analytics') {
            foreach ($curriculums as $cur) {
                // Fetch student enrollments for this curriculum
                $enrollments = \App\Models\Educational\Student\StudentEnrollment::where('curriculum_id', $cur->id)
                    ->with('student.userInformation')
                    ->get();

                $cur->student_count = $enrollments->count();
                $cur->male_count = $enrollments->filter(function ($e) {
                    $g = $e->student->userInformation->gender ?? '';

                    return in_array($g, ['Male', 'ប្រុស']);
                })->count();
                $cur->female_count = $enrollments->filter(function ($e) {
                    $g = $e->student->userInformation->gender ?? '';

                    return in_array($g, ['Female', 'ស្រី']);
                })->count();

                // Paid students (assuming status 'active' or similar means paid/enrolled)
                $cur->paid_count = $enrollments->where('status', 'active')->count();

                // Has Timetable?
                $cur->has_timetable = \App\Models\Educational\Timetable::where([
                    'academic_year_id' => $cur->academic_year_id,
                    'major_degree_level_id' => $cur->major_degree_level_id,
                    'shift_id' => $cur->shift_id,
                    'year_level' => $cur->year_level,
                    'semester_id' => $cur->semester_id,
                    'generation_id' => $cur->generation_id,
                ])->exists();

                // Has Scores?
                $cur->has_scores = \App\Models\Educational\Score\Score::whereIn('student_enrollment_id', $enrollments->pluck('id'))
                    ->where('semester_id', $cur->semester_id)
                    ->exists();
            }
        }

        $groupedData = null;

        if ($reportType === 'major') {
            $groupedData = $curriculums->groupBy(function ($c) {
                return $c->majorDegreeLevel->major->name ?? 'Other';
            });
        } elseif ($reportType === 'year') {
            $groupedData = $curriculums->groupBy(function ($c) {
                return $c->academicYear->name ?? 'Other';
            });
        }

        return [
            'curriculums' => $curriculums,
            'groupedData' => $groupedData,
            'reportType' => $reportType,
            'filters' => $request->all(),
            'major' => Major::find($request->major_id),
            'academicYear' => \App\Models\Educational\Calendar\AcademicYear::find($request->academic_year_id),
            'exportedBy' => auth()->user()->name ?? auth()->user()->email,
            'date' => now()->format('d/m/Y'),
        ];
    }

    public function getJson(Request $request)
    {
        try {
            $query = Curriculum::with([
                'majorDegreeLevel',
                'majorDegreeLevel.degreeLevel:id,name',
                'majorDegreeLevel.major:id,name',
                'academicYear:id,name,generations',
                'semester:id,name',
                'generation:id,generations as name',
                'studyShift:id,name',
            ])
                ->has('majorDegreeLevel')
                ->has('academicYear')
                ->has('semester')
                ->has('generation')
                ->has('studyShift')
                ->where('is_active', true)
                ->orderBy('year_level', 'asc')
                ->orderBy('semester_id', 'asc')
                ->orderBy('shift_id', 'asc')
                ->orderBy('generation_id', 'asc')
                ->orderBy('academic_year_id', 'asc');

            if ($request->major_id) {
                $query->whereHas('majorDegreeLevel', fn ($q) => $q->where('major_id', $request->major_id));
            }

            if ($request->major_degree_level_id) {
                $query->where('major_degree_level_id', $request->major_degree_level_id);
            }

            if ($request->academic_year_id) {
                $query->where('academic_year_id', $request->academic_year_id);
            }

            if ($request->semester_id) {
                $query->where('semester_id', $request->semester_id);
            }

            if ($request->generation_id) {
                $query->where('generation_id', $request->generation_id);
            }

            if ($request->shift_id) {
                $query->where('shift_id', $request->shift_id);
            }

            if ($request->year_level) {
                $query->where('year_level', $request->year_level);
            }

            return response()->json([
                'curriculums' => $query->latest()->get(),
                'shifts' => StudyShift::all(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get curriculum JSON: '.$e->getMessage());

            return response()->json(['error' => 'Failed to load data'], 500);
        }
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        try {
            $import = new \App\Imports\CurriculumsImport;
            \Maatwebsite\Excel\Facades\Excel::import($import, $request->file('file'));

            $msg = "បាននាំចូលកម្មវិធីសិក្សាចំនួន {$import->getImportedCurriculums()} និងមុខវិជ្ជាចំនួន {$import->getImportedSubjects()} ដោយជោគជ័យ ✅";
            if (count($import->getErrors()) > 0) {
                $msg .= ' មានបញ្ហាមួយចំនួន៖ '.implode(', ', array_slice($import->getErrors(), 0, 3));
            }

            return response()->json([
                'success' => true,
                'message' => $msg,
            ]);
        } catch (\Exception $e) {
            Log::error('Curriculum Import failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'បរាជ័យក្នុងការនាំចូលកម្មវិធីសិក្សា ❌៖ '.$e->getMessage(),
            ], 500);
        }
    }

    public function importPreview(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        try {
            $array = \Maatwebsite\Excel\Facades\Excel::toArray(
                new class implements \Maatwebsite\Excel\Concerns\WithMultipleSheets
                {
                    public function sheets(): array
                    {
                        return [
                            0 => new class implements \Maatwebsite\Excel\Concerns\ToCollection, \Maatwebsite\Excel\Concerns\WithHeadingRow
                            {
                                public function collection(\Illuminate\Support\Collection $rows) {}
                            },
                            1 => new class implements \Maatwebsite\Excel\Concerns\ToCollection, \Maatwebsite\Excel\Concerns\WithHeadingRow
                            {
                                public function collection(\Illuminate\Support\Collection $rows) {}
                            },
                        ];
                    }
                },
                $request->file('file')
            );

            $curriculumRows = $array[0] ?? [];
            $subjectRows = $array[1] ?? [];

            // 1. Format curriculums
            $formattedCurriculums = array_map(function ($row) {
                return [
                    'id' => isset($row['id']) && trim($row['id']) !== '' ? (int) $row['id'] : null,
                    'name' => trim($row['class_name'] ?? $row['name'] ?? ''),
                    'academic_year_name' => trim($row['academic_year'] ?? ''),
                    'major_name' => trim($row['major'] ?? ''),
                    'degree_level_name' => trim($row['degree_level'] ?? ''),
                    'year_level' => isset($row['year_level']) && trim($row['year_level']) !== '' ? (int) $row['year_level'] : 1,
                    'semester_name' => trim($row['semester'] ?? ''),
                    'shift_name' => trim($row['study_shift'] ?? ''),
                    'generation_name' => trim($row['generation'] ?? ''),
                    'max_students' => isset($row['max_students']) && trim($row['max_students']) !== '' ? (int) $row['max_students'] : 50,
                    'is_active' => isset($row['active']) ? (strtolower(trim($row['active'])) === 'yes' || strtolower(trim($row['active'])) === 'true') : true,
                ];
            }, $curriculumRows);

            // Filter out empty rows
            $formattedCurriculums = array_values(array_filter($formattedCurriculums, function ($row) {
                return ! empty($row['name']) || ! empty($row['major_name']);
            }));

            // 2. Format subjects
            $formattedSubjects = array_map(function ($row) {
                return [
                    'curriculum_id' => isset($row['curriculum_id']) && trim($row['curriculum_id']) !== '' ? (int) $row['curriculum_id'] : null,
                    'class_name' => trim($row['class_name'] ?? ''),
                    'academic_year_name' => trim($row['academic_year'] ?? ''),
                    'major_name' => trim($row['major'] ?? ''),
                    'subject_code' => trim($row['subject_code'] ?? ''),
                    'subject_name' => trim($row['subject_name'] ?? ''),
                    'credit' => isset($row['credit']) && trim($row['credit']) !== '' ? (int) $row['credit'] : 3,
                    'teacher_code' => trim($row['teacher_code'] ?? ''),
                    'teacher_name' => trim($row['teacher_name'] ?? ''),
                    'hours' => isset($row['hours']) && trim($row['hours']) !== '' ? (int) $row['hours'] : 0,
                    'sessions' => isset($row['sessions']) && trim($row['sessions']) !== '' ? (int) $row['sessions'] : 0,
                ];
            }, $subjectRows);

            $formattedSubjects = array_values(array_filter($formattedSubjects, function ($row) {
                return ! empty($row['subject_name']) || ! empty($row['subject_code']) || ! empty($row['class_name']);
            }));

            $checkedData = $this->checkImportData($formattedCurriculums, $formattedSubjects);

            return response()->json([
                'success' => true,
                'data' => $checkedData,
            ]);
        } catch (\Exception $e) {
            Log::error('Curriculum import preview failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to parse Excel file: '.$e->getMessage(),
            ], 500);
        }
    }

    public function importCheck(Request $request)
    {
        $request->validate([
            'curriculums' => 'required|array',
            'subjects' => 'required|array',
        ]);

        try {
            $checkedData = $this->checkImportData($request->curriculums, $request->subjects);

            return response()->json([
                'success' => true,
                'data' => $checkedData,
            ]);
        } catch (\Exception $e) {
            Log::error('Curriculum import check failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to validate curriculum: '.$e->getMessage(),
            ], 500);
        }
    }

    private function checkImportData(array $curriculums, array $subjects): array
    {
        $resolvedCurriculums = [];
        $resolvedSubjects = [];

        $academicYears = \App\Models\Educational\Calendar\AcademicYear::all();
        $semesters = \App\Models\Educational\Calendar\Semester::all();
        $studyShifts = \App\Models\Educational\Timetable\StudyShift::all();

        $mdlQuery = \App\Models\Educational\Structure\MajorDegreeLevel::with(['major.department', 'degreeLevel']);
        if (auth()->check() && auth()->user()->faculty_id) {
            $userFacultyId = auth()->user()->faculty_id;
            $mdlQuery->whereHas('major.department', function ($q) use ($userFacultyId) {
                $q->where('faculty_id', $userFacultyId);
            });
        }
        $majorDegreeLevels = $mdlQuery->get();

        $clean = function (?string $str) {
            if ($str === null) {
                return '';
            }
            $normalized = preg_replace('/[\s\x{200B}\x{200C}\x{200D}\x{FEFF}]+/u', '', $str);

            return mb_strtolower($normalized, 'UTF-8');
        };

        // 1. Resolve Curriculums
        foreach ($curriculums as $index => $row) {
            $id = isset($row['id']) && (int) $row['id'] > 0 ? (int) $row['id'] : null;
            $name = trim($row['name'] ?? '');
            $yearLevel = isset($row['year_level']) && (int) $row['year_level'] > 0 ? (int) $row['year_level'] : 1;
            $maxStudents = isset($row['max_students']) && (int) $row['max_students'] > 0 ? (int) $row['max_students'] : 50;

            // Resolve Academic Year
            $ayId = $row['academic_year_id'] ?? null;
            $ay = null;
            if ($ayId) {
                $ay = $academicYears->firstWhere('id', $ayId);
            } elseif (! empty($row['academic_year_name'])) {
                $ayName = $clean($row['academic_year_name']);
                $ay = $academicYears->first(fn ($y) => $clean($y->name) === $ayName);
            }
            $row['academic_year_id'] = $ay ? $ay->id : null;
            $row['academic_year_name'] = $ay ? $ay->name : ($row['academic_year_name'] ?? '');

            // Resolve Major Degree Level
            $mdlId = $row['major_degree_level_id'] ?? null;
            $mdl = null;
            if ($mdlId) {
                $mdl = $majorDegreeLevels->firstWhere('id', $mdlId);
            } else {
                $majorName = $clean($row['major_name'] ?? '');
                $degreeName = $clean($row['degree_level_name'] ?? '');
                $mdl = $majorDegreeLevels->first(function ($m) use ($clean, $majorName, $degreeName) {
                    return $clean($m->major?->name) === $majorName && (! $degreeName || $clean($m->degreeLevel?->name) === $degreeName);
                });
            }
            $row['major_degree_level_id'] = $mdl ? $mdl->id : null;
            $row['major_name'] = $mdl ? $mdl->major?->name : ($row['major_name'] ?? '');
            $row['degree_level_name'] = $mdl ? $mdl->degreeLevel?->name : ($row['degree_level_name'] ?? '');

            // Resolve Semester
            // NOTE: academic_semesters.name is stored as an integer (1, 2, 3…)
            $semesterId = $row['semester_id'] ?? null;
            $semester = null;
            if ($semesterId) {
                $semester = $semesters->firstWhere('id', $semesterId);
            } elseif (! empty($row['semester_name']) && $ay) {
                $semNameRaw = (string) ($row['semester_name']);
                // Try extracting numeric part: 'Semester 1' → 1, '1' → 1
                $semNameNumeric = preg_match('/\d+/', $semNameRaw, $m) ? (int) $m[0] : null;
                $semNameClean = $clean($semNameRaw);
                $semester = $semesters->where('academic_year_id', $ay->id)->first(function ($s) use ($semNameNumeric, $semNameClean, $clean) {
                    // Compare by integer name first (since name column is integer)
                    if ($semNameNumeric !== null && (int) $s->name === $semNameNumeric) {
                        return true;
                    }

                    // Fall back to cleaned string comparison
                    return $clean((string) $s->name) === $semNameClean;
                });
            }
            $row['semester_id'] = $semester ? $semester->id : null;
            $row['semester_name'] = $semester ? $semester->name : ($row['semester_name'] ?? '');

            // Resolve Study Shift
            $shiftId = $row['shift_id'] ?? null;
            $shift = null;
            if ($shiftId) {
                $shift = $studyShifts->firstWhere('id', $shiftId);
            } elseif (! empty($row['shift_name'])) {
                $shiftName = $clean($row['shift_name']);
                $shift = $studyShifts->first(fn ($s) => $clean($s->name) === $shiftName);
            }
            $row['shift_id'] = $shift ? $shift->id : null;
            $row['shift_name'] = $shift ? $shift->name : ($row['shift_name'] ?? '');

            // Resolve Generation
            $genId = $row['generation_id'] ?? null;
            $gen = null;
            if ($genId) {
                $gen = $academicYears->firstWhere('id', $genId);
            } elseif (! empty($row['generation_name'])) {
                $genName = $clean($row['generation_name']);
                $gen = $academicYears->first(fn ($y) => $clean($y->name) === $genName || $clean($y->generations) === $genName);
            }
            if (! $gen && $ay) {
                $gen = $ay;
            }
            $row['generation_id'] = $gen ? $gen->id : null;
            $row['generation_name'] = $gen ? ($gen->generations ?? $gen->name) : ($row['generation_name'] ?? '');

            // Check if curriculum exists in database
            $curriculum = null;
            if ($id) {
                $curriculum = Curriculum::find($id);
            } else {
                if ($row['major_degree_level_id'] && $row['academic_year_id'] && $row['semester_id']) {
                    $curriculum = Curriculum::where('major_degree_level_id', $row['major_degree_level_id'])
                        ->where('academic_year_id', $row['academic_year_id'])
                        ->where('semester_id', $row['semester_id'])
                        ->where('shift_id', $row['shift_id'])
                        ->where('year_level', $yearLevel)
                        ->where('generation_id', $row['generation_id'])
                        ->first();
                }
            }

            if ($curriculum) {
                $row['id'] = $curriculum->id;
                $row['status'] = 'កម្មវិធីសិក្សាមានរួចហើយ (នឹងធ្វើបច្ចុប្បន្នភាព)';
                $row['status_color'] = 'orange';
                $row['status_code'] = 'update';
            } else {
                $row['status'] = 'កម្មវិធីសិក្សាថ្មី (នឹងត្រូវបង្កើត)';
                $row['status_color'] = 'success';
                $row['status_code'] = 'new';
            }

            $row['temp_id'] = $row['temp_id'] ?? 'temp_'.$index;

            $resolvedCurriculums[] = $row;
        }

        // 2. Resolve Subjects
        $subjQuery = \App\Models\Educational\Structure\Subject::query();
        if (auth()->check() && auth()->user()->faculty_id) {
            $subjQuery->where('faculty_id', auth()->user()->faculty_id);
        }
        $allSubjects = $subjQuery->get();
        $allTeachers = \App\Models\Educational\Teacher\Teacher::with('userInformation')->get();

        foreach ($subjects as $row) {
            $curriculumId = isset($row['curriculum_id']) && (int) $row['curriculum_id'] > 0 ? (int) $row['curriculum_id'] : null;
            $className = trim($row['class_name'] ?? '');

            $matchedCurriculum = null;
            if ($curriculumId) {
                $matchedCurriculum = collect($resolvedCurriculums)->firstWhere('id', $curriculumId);
            }
            if (! $matchedCurriculum && ! empty($className)) {
                $matchedCurriculum = collect($resolvedCurriculums)->first(function ($c) use ($clean, $className) {
                    return $clean($c['name']) === $clean($className);
                });
            }

            if ($matchedCurriculum) {
                $row['curriculum_id'] = $matchedCurriculum['id'] ?? null;
                $row['curriculum_temp_id'] = $matchedCurriculum['temp_id'] ?? null;
                $row['class_name'] = $matchedCurriculum['name'];
            } else {
                $row['curriculum_id'] = null;
                $row['curriculum_temp_id'] = null;
                $row['class_name'] = $className;
            }

            // Resolve Subject
            $subjectId = $row['subject_id'] ?? null;
            $subject = null;
            if ($subjectId) {
                $subject = $allSubjects->firstWhere('id', $subjectId);
            } else {
                $subCode = $clean($row['subject_code'] ?? '');
                $subName = $clean($row['subject_name'] ?? '');

                if ($subCode) {
                    $subject = $allSubjects->first(fn ($s) => $clean($s->code) === $subCode);
                }
                if (! $subject && $subName) {
                    $subject = $allSubjects->first(fn ($s) => $clean($s->name) === $subName);
                }
            }
            $row['subject_id'] = $subject ? $subject->id : null;
            $row['subject_name'] = $subject ? $subject->name : ($row['subject_name'] ?? '');
            $row['subject_code'] = $subject ? $subject->code : ($row['subject_code'] ?? '');
            $row['credit'] = isset($row['credit']) && (int) $row['credit'] > 0 ? (int) $row['credit'] : ($subject ? $subject->credit : 3);

            // Resolve Teacher
            $teacherId = $row['teacher_id'] ?? null;
            $teacher = null;
            if ($teacherId) {
                $teacher = $allTeachers->firstWhere('id', $teacherId);
            } else {
                $teacherCode = $clean($row['teacher_code'] ?? '');
                if ($teacherCode) {
                    $teacher = $allTeachers->first(fn ($t) => $clean($t->code) === $teacherCode);
                }
            }
            $row['teacher_id'] = $teacher ? $teacher->id : null;
            $row['teacher_code'] = $teacher ? $teacher->code : ($row['teacher_code'] ?? '');

            $teacherName = '';
            if ($teacher && $teacher->userInformation) {
                $teacherName = trim(($teacher->userInformation->first_name ?? '').' '.($teacher->userInformation->last_name ?? ''));
            }
            $row['teacher_name'] = $teacherName ?: ($row['teacher_name'] ?? '');

            $row['hours'] = isset($row['hours']) ? (int) $row['hours'] : 0;
            $row['sessions'] = isset($row['sessions']) ? (int) $row['sessions'] : 0;

            if (! $matchedCurriculum) {
                $row['status'] = 'រកមិនឃើញកម្មវិធីសិក្សា';
                $row['status_color'] = 'red';
                $row['status_code'] = 'orphan';
            } elseif (! $subject) {
                $row['status'] = 'រកមិនឃើញមុខវិជ្ជា';
                $row['status_color'] = 'red';
                $row['status_code'] = 'missing_subject';
            } else {
                $dbAttached = false;
                if (isset($matchedCurriculum['id']) && $matchedCurriculum['id']) {
                    $dbAttached = \DB::table('curriculum_subjects')
                        ->where('curriculum_id', $matchedCurriculum['id'])
                        ->where('subject_id', $subject->id)
                        ->exists();
                }
                if ($dbAttached) {
                    $row['status'] = 'មានភ្ជាប់រួចហើយ (នឹងធ្វើបច្ចុប្បន្នភាព)';
                    $row['status_color'] = 'orange';
                    $row['status_code'] = 'update';
                } else {
                    $row['status'] = 'មុខវិជ្ជាថ្មី (នឹងត្រូវភ្ជាប់)';
                    $row['status_color'] = 'success';
                    $row['status_code'] = 'new';
                }
            }

            $resolvedSubjects[] = $row;
        }

        return [
            'curriculums' => $resolvedCurriculums,
            'subjects' => $resolvedSubjects,
        ];
    }

    public function importFinal(Request $request)
    {
        $request->validate([
            'curriculums' => 'required|array',
            'subjects' => 'required|array',
        ]);

        try {
            $curriculumsCreated = 0;
            $curriculumsUpdated = 0;
            $subjectsAttached = 0;
            $failedCount = 0;
            $skippedCount = 0;

            $curriculumIdMap = [];

            // 1. Process Curriculums
            foreach ($request->curriculums as $row) {
                $name = trim($row['name'] ?? '');
                if (empty($name)) {
                    $skippedCount++;

                    continue;
                }

                $majorDegreeLevelId = $row['major_degree_level_id'] ?? null;
                $academicYearId = $row['academic_year_id'] ?? null;
                $semesterId = $row['semester_id'] ?? null;

                if (! $majorDegreeLevelId || ! $academicYearId) {
                    $failedCount++;

                    continue;
                }

                try {
                    \Illuminate\Support\Facades\DB::beginTransaction();

                    $curriculum = null;
                    $id = isset($row['id']) && (int) $row['id'] > 0 ? (int) $row['id'] : null;

                    if ($id) {
                        $curriculum = Curriculum::find($id);
                    } else {
                        $curriculum = Curriculum::where('major_degree_level_id', $majorDegreeLevelId)
                            ->where('academic_year_id', $academicYearId)
                            ->where('semester_id', $semesterId)
                            ->where('shift_id', $row['shift_id'] ?? null)
                            ->where('year_level', $row['year_level'] ?? 1)
                            ->where('generation_id', $row['generation_id'] ?? null)
                            ->first();
                    }

                    $data = [
                        'name' => $name,
                        'major_degree_level_id' => $majorDegreeLevelId,
                        'academic_year_id' => $academicYearId,
                        'semester_id' => $semesterId,
                        'shift_id' => $row['shift_id'] ?? null,
                        'year_level' => $row['year_level'] ?? 1,
                        'generation_id' => $row['generation_id'] ?? $academicYearId,
                        'max_students' => $row['max_students'] ?? 50,
                        'is_active' => isset($row['is_active']) ? (bool) $row['is_active'] : true,
                    ];

                    if ($curriculum) {
                        $curriculum->update($data);
                        $curriculumsUpdated++;
                    } else {
                        $curriculum = Curriculum::create($data);
                        $curriculumsCreated++;
                    }

                    \Illuminate\Support\Facades\DB::commit();

                    if (isset($row['temp_id'])) {
                        $curriculumIdMap[$row['temp_id']] = $curriculum->id;
                    }
                    $curriculumIdMap['name_'.mb_strtolower(preg_replace('/\s+/', '', $name), 'UTF-8')] = $curriculum->id;

                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\DB::rollBack();
                    Log::error('Curriculum import row failed: '.$e->getMessage());
                    $failedCount++;
                }
            }

            // 2. Process Subjects & Teachers
            foreach ($request->subjects as $row) {
                $subjectId = $row['subject_id'] ?? null;
                if (! $subjectId) {
                    $skippedCount++;

                    continue;
                }

                $curriculumId = $row['curriculum_id'] ?? null;
                if (! $curriculumId) {
                    if (isset($row['curriculum_temp_id']) && isset($curriculumIdMap[$row['curriculum_temp_id']])) {
                        $curriculumId = $curriculumIdMap[$row['curriculum_temp_id']];
                    }
                    if (! $curriculumId && ! empty($row['class_name'])) {
                        $cleanClassName = 'name_'.mb_strtolower(preg_replace('/\s+/', '', $row['class_name']), 'UTF-8');
                        if (isset($curriculumIdMap[$cleanClassName])) {
                            $curriculumId = $curriculumIdMap[$cleanClassName];
                        }
                    }
                }

                if (! $curriculumId) {
                    $failedCount++;

                    continue;
                }

                try {
                    \Illuminate\Support\Facades\DB::beginTransaction();

                    \App\Models\Educational\Curriculum\CurriculumSubject::updateOrCreate(
                        [
                            'curriculum_id' => $curriculumId,
                            'subject_id' => $subjectId,
                        ],
                        [
                            'teacher_id' => $row['teacher_id'] ?? null,
                            'credit' => $row['credit'] ?? 3,
                            'hours' => $row['hours'] ?? null,
                            'sessions' => $row['sessions'] ?? null,
                        ]
                    );

                    \Illuminate\Support\Facades\DB::commit();
                    $subjectsAttached++;
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\DB::rollBack();
                    Log::error('Curriculum subject attach row failed: '.$e->getMessage());
                    $failedCount++;
                }
            }

            return response()->json([
                'success' => true,
                'message' => "នាំចូលដោយជោគជ័យ! បង្កើតថ្មី៖ {$curriculumsCreated}, ធ្វើបច្ចុប្បន្នភាព៖ {$curriculumsUpdated}, ភ្ជាប់មុខវិជ្ជា៖ {$subjectsAttached}, រំលង៖ {$skippedCount}, បរាជ័យ៖ {$failedCount}",
                'curriculums_created' => $curriculumsCreated,
                'curriculums_updated' => $curriculumsUpdated,
                'subjects_attached' => $subjectsAttached,
                'failed_count' => $failedCount,
            ]);

        } catch (\Exception $e) {
            Log::error('Curriculum final import failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to save imported curriculums: '.$e->getMessage(),
            ], 500);
        }
    }
}
