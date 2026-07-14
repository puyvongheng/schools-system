<?php

namespace App\Http\Controllers\Educational\Evaluation;

use App\Enums\EvaluatorType;
use App\Http\Controllers\Controller;
use App\Models\Educational\Evaluation\Evaluation;
use App\Models\Educational\Evaluation\EvaluationForm;
use App\Models\Educational\Evaluation\EvaluationScore;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Teacher\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PublicEvaluationController extends Controller
{
    public function showCustomForm(Request $request, $slug)
    {

        // ​get bease 64 convet to id and find form
        $formId = null;
        $formId = tap(base64_decode($slug, true), function ($decoded) {
            if (! $decoded || ! is_numeric($decoded)) {
                abort(404, 'Data Not Found');
            }
        });

        // get and save form to cahe to protict when user many request to load this form
        $evalForm = Cache::remember("evaluation_form_id_{$formId}", 2592000, function () use ($formId) {
            return EvaluationForm::with(['criteria', 'teachers.userInformation', 'majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'studyShift', 'academicYear', 'semester'])->findOrFail($formId);
        });

        // Check login
        if ($evalForm->requires_login && ! auth()->check()) {
            return redirect()->route('login')->with('info', 'សូមចូលប្រើគណនី (Login) ដើម្បីបំពេញទម្រង់វាយតម្លៃនេះ។');
        }
        // Check if form is active
        if (! $evalForm->is_active) {
            abort(403, 'This form is currently inactive.');
        }
        // Check if form is expired
        if ($evalForm->expires_at && $evalForm->expires_at->isPast()) {
            abort(403, 'This evaluation form has expired (ផុតកំណត់).');
        }

        // if require loging check user is student and check enrollment
        if (auth()->check() && $evalForm->requires_login) {
            if ($evalForm->evaluator_type == EvaluatorType::STUDENT) {
                $student = auth()->user()->student;
                // Check if user is not a student
                if (! $student) {
                    abort(403, 'អ្នកមិនមែនជា Student ទេ។');
                }
                if ($student) {
                    $isEnrolled = StudentEnrollment::where('student_id', $student->id)
                        ->where('academic_year_id', $evalForm->academic_year_id)
                        ->where('semester_id', $evalForm->semester_id)
                        ->whereHas('curriculum', function ($q) use ($evalForm) {
                            $q->where('major_degree_level_id', $evalForm->major_degree_level_id);
                            if ($evalForm->study_shift_id) {
                                $q->where('shift_id', $evalForm->study_shift_id);
                            }
                        })
                        ->exists();
                    if (! $isEnrolled) {
                        abort(403, 'អ្នកមិនអាចចូលបំពេញទម្រង់នេះបានទេ ព្រោះព័ត៌មានការចុះឈ្មោះរបស់អ្នកមិនត្រូវគ្នាជាមួយទម្រង់វាយតម្លៃនេះឡើយ (Enrollment Mismatch)។');
                    }
                }
            }
            if ($evalForm->evaluator_type == EvaluatorType::MANAGEMENT) {
                $teacher = auth()->user()->teacher;
                $isManagement = $teacher && $teacher->position && $teacher->position->value !== 'teacher';
                if (! $isManagement) {
                    abort(403, 'អ្នកមិនមែនជាថ្នាក់ដឹកនាំគ្មានសិទ្ធិទេ (Management only)');
                }
            }
        }

        // Check if already
        $hasAlreadySubmitted = false;
        if (auth()->check() || ! $evalForm->requires_login) {
            $teacherIds = $evalForm->teachers->pluck('id')->toArray();
            $hasAlreadySubmitted = Evaluation::verify($evalForm->id, $evalForm->academic_year_id, $teacherIds);
            if ($hasAlreadySubmitted) {
                // Redirect to success page instead of aborting
                return Inertia::render('Educational/Evaluation/Public/EvaluationForm', [
                    'data' => array_merge($evalForm->toArray(), [
                        'teachers' => null,
                        'hasAlreadySubmitted' => $hasAlreadySubmitted,
                    ]),
                ]);
            }
        }

        // Check response limit
        $teachersCountForLimit = max(1, $evalForm->teachers->count());
        $participantCount = ceil($evalForm->evaluations()->count() / $teachersCountForLimit);
        if ($evalForm->response_limit && $participantCount >= $evalForm->response_limit) {
            abort(403, 'ទម្រង់នេះបានទទួលមតិគ្រប់ចំនួនកំណត់ហើយ (Reached response limit: '.$evalForm->response_limit.')');
        }

        // $teachersList = $evalForm->teachers->count() > 0 ? $evalForm->teachers : Teacher::with('userInformation')->get();

        // 7. Get Teacher Lists & Stats
        $teachersList = $evalForm->teachers->isNotEmpty() ? $evalForm->teachers : Teacher::with('userInformation')->get();

        // Prevent self-evaluation
        $currentTeacherId = auth()->check() && auth()->user()->teacher ? auth()->user()->teacher->id : null;
        if ($currentTeacherId) {
            $teachersList = $teachersList->filter(function ($t) use ($currentTeacherId) {
                return $t->id !== $currentTeacherId;
            })->values();
        }

        $authTeacherKey = $currentTeacherId ?? 'none';
        $cacheKey = "evaluation_form_teachers_{$evalForm->id}_{$authTeacherKey}";

        \App\Services\CacheHelper::registerKey("evaluation_form_{$evalForm->id}_keys", $cacheKey);
        \App\Services\CacheHelper::registerKey('evaluation_form_teachers_keys', $cacheKey);

        $teachers = Cache::remember($cacheKey, 2592000, function () use ($teachersList) {
            $subjects = Subject::getCachedList();

            return $teachersList->map(function ($t) use ($subjects) {
                $subjectName = null;
                if ($t->pivot && $t->pivot->subject_id) {
                    $subject = $subjects->firstWhere('id', $t->pivot->subject_id);
                    $subjectName = $subject ? $subject->name : null;
                }

                return [
                    'id' => $t->id,
                    'name' => $t->userInformation->full_name ?? $t->code,
                    'gender' => $t->userInformation->gender,
                    'avatar' => $t->userInformation->avatar ? asset('storage/'.$t->userInformation->avatar) : null,
                    'subject_name' => $subjectName,
                ];
            })->toArray();
        });

        return Inertia::render('Educational/Evaluation/Public/EvaluationForm', [
            'data' => array_merge($evalForm->toArray(), [
                'teachers' => $teachers,
                'hasAlreadySubmitted' => $hasAlreadySubmitted,
            ]),
        ])->withViewData([
            'meta_title' => $evalForm->title,
            'meta_description' => 'ឆ្នាំសិក្សា៖ '.($evalForm->academicYear->name ?? '').' | ឆមាស៖ '.($evalForm->semester->name ?? '').' | វាយតម្លៃ៖ '.($evalForm->category->name ?? ''),
        ]);
    }

    public function store(Request $request)
    {
        if ($request->has('evaluations') && is_array($request->evaluations)) {
            $request->validate([
                'form_id' => 'required|exists:evaluation_forms,id',
                'evaluations' => 'required|array',
                'evaluations.*.teacher_id' => 'required|exists:teachers,id',
                'evaluations.*.scores' => 'required|array',
                'evaluations.*.scores.*.criteria_id' => 'required|exists:evaluation_criteria,id',
                'evaluations.*.scores.*.score' => 'required|integer|between:1,5',
            ]);
        } else {
            $request->validate([
                'form_id' => 'required|exists:evaluation_forms,id',
                'teacher_id' => 'required|exists:teachers,id',
                'scores' => 'required|array',
                'scores.*.criteria_id' => 'required|exists:evaluation_criteria,id',
                'scores.*.score' => 'required|integer|between:1,5',
            ]);
        }

        if (auth()->check() && auth()->user()->teacher) {
            $myTeacherId = auth()->user()->teacher->id;
            if ($request->has('evaluations')) {
                foreach ($request->evaluations as $eval) {
                    if ($eval['teacher_id'] == $myTeacherId) {
                        return back()->with('error', 'អ្នកមិនអាចវាយតម្លៃខ្លួនឯងបានទេ។ (You cannot evaluate yourself)');
                    }
                }
            } else {
                if ($request->teacher_id == $myTeacherId) {
                    return back()->with('error', 'អ្នកមិនអាចវាយតម្លៃខ្លួនឯងបានទេ។ (You cannot evaluate yourself)');
                }
            }
        }
        $form = EvaluationForm::with(['teachers'])->withCount('teachers')->find($request->form_id);
        // ពិនិត្យមើលថាតើទម្រង់នេះមានកំណត់ចំនួន response (Response Limit) ឬអត់
        if ($form && $form->response_limit) {
            // ស្វែងរកចំនួនគ្រូសរុបក្នុងទម្រង់នេះ (យ៉ាងហោចណាស់គឺ ១ ដើម្បីជៀសវាងការចែកនឹងសូន្យ)
            $teachersCount = max(1, $form->teachers_count);

            // គណនាចំនួនអ្នកចូលរួមបច្ចុប្បន្ន
            // (ចំនួន evaluation សរុប ÷ ចំនួនគ្រូ)

            $currentParticipants = ceil($form->evaluations()->count() / $teachersCount);

            // ពិនិត្យថាបានលើស limit ឬអត់

            if ($currentParticipants >= $form->response_limit) {

                // ពិនិត្យថា user នេះ (student/guest) បានចាប់ផ្តើមវាយតម្លៃរួចហើយឬនៅ
                $has = false; // defull មិនទានបានវាតតម្លែ

                // ពិនិត្យថា user នេះ (student/guest) បានចាប់ផ្តើមវាយតម្លៃរួចហើយឬនៅ
                if (auth()->check() || ! $form->requires_login) {
                    $teacherIds = $form->teachers->pluck('id')->toArray();
                    $has = Evaluation::verify($form->id, $form->academic_year_id, $teacherIds);
                }

                if (! $has) {
                    return back()->with('error', 'ទម្រង់នេះបានទទួលមតិគ្រប់ចំនួនកំណត់ហើយ។ (Reached response limit)');
                }
            }
        }

        DB::transaction(function () use ($request) {
            if ($request->has('evaluations')) {
                foreach ($request->evaluations as $evalData) {
                    $evaluation = Evaluation::createWithHashing([
                        'form_id' => $request->form_id,
                        'teacher_id' => $evalData['teacher_id'],
                        'good_points' => $evalData['good_points'] ?? null,
                        'improvements' => $evalData['improvements'] ?? null,
                    ]);
                    foreach ($evalData['scores'] as $scoreData) {
                        EvaluationScore::create([
                            'evaluation_id' => $evaluation->id,
                            'criteria_id' => $scoreData['criteria_id'],
                            'score' => $scoreData['score'],
                        ]);
                    }
                }
            } else {
                $evaluation = Evaluation::createWithHashing([
                    'form_id' => $request->form_id,
                    'teacher_id' => $request->teacher_id,
                    'good_points' => $request->good_points,
                    'improvements' => $request->improvements,
                ]);
                foreach ($request->scores as $scoreData) {
                    EvaluationScore::create([
                        'evaluation_id' => $evaluation->id,
                        'criteria_id' => $scoreData['criteria_id'],
                        'score' => $scoreData['score'],
                    ]);
                }
            }
        });

        // Broadcast the event for real-time updates
        event(new \App\Events\Evaluation\EvaluationStored($request->form_id));
        Cache::forget('evaluation_teacher_stats');

        return back()->with('success', 'Evaluation submitted successfully!');
    }

    public function getTeacherSubjects($teacherId, Request $request)
    {
        $forms = EvaluationForm::where('evaluator_type', 'student')
            ->whereHas('teachers', function ($q) use ($teacherId, $request) {
                $q->where('teacher_id', $teacherId)
                    ->where('academic_year_id', $request->academic_year_id)
                    ->where('semester_id', $request->semester_id);
            })
            ->with([
                'majorDegreeLevel.major',
                'academicYear',

                'semester',
                'studyShift',
                'teachers' => function ($q) use ($teacherId) {
                    $q->where('teacher_id', $teacherId);
                },
            ])
            ->get();

        $results = [];
        foreach ($forms as $form) {
            // រត់ Loop លើ teachers ទាំងអស់ដែលមានក្នុង Form នោះ (ករណីមានលើសពី ១ មុខវិជ្ជា)
            foreach ($form->teachers as $teacher) {
                $pivot = $teacher->pivot;
                $subject = ($pivot && $pivot->subject_id) ? \App\Models\Educational\Structure\Subject::find($pivot->subject_id) : null;

                $results[] = [
                    'id' => $form->id.'-'.($subject->id ?? 0),
                    'subject_name' => $subject ? $subject->name : 'មិនមានមុខវិជ្ជា',
                    'major_name' => $form->majorDegreeLevel->major->name ?? 'N/A',
                    'academic_year_name' => $form->academicYear->name ?? 'N/A',
                    'semester_name' => $form->semester->name ?? 'N/A',
                    'shift_name' => $form->studyShift->name ?? 'N/A',
                    'year_level' => $form->year_level,
                ];
            }
        }

        // ឆែក unique ផ្អែកលើ ID របស់ Form និង Subject វិញ ដើម្បីកុំឱ្យបាត់ថ្នាក់ដែលជាន់ព័ត៌មានគ្នា
        $unique = collect($results)->values()->all();

        return response()->json($unique);
    }
}
