<?php

namespace App\Http\Controllers\Educational\Evaluation;

use App\Http\Controllers\Controller;
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Evaluation\Evaluation;
use App\Models\Educational\Evaluation\EvaluationForm;
use App\Models\Educational\Evaluation\EvaluationScore;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class PublicEvaluationController extends Controller
{
    public function showCustomForm(Request $request, $slug)
    {
        $formId = null;
        try {
            $decoded = base64_decode($slug, true);
            if ($decoded && is_numeric($decoded)) {
                $formId = $decoded;
            }
        } catch (\Exception $e) {

        }

        if ($formId) {
            $evalForm = EvaluationForm::with(['criteria', 'subject', 'teachers.userInformation', 'majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'studyShift', 'academicYear', 'semester'])->findOrFail($formId);
        } else {
            $evalForm = EvaluationForm::with(['criteria', 'subject', 'teachers.userInformation', 'majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'studyShift', 'academicYear', 'semester'])->where('slug', $slug)->firstOrFail();
        }

        // Check login requirement
        if ($evalForm->requires_login && !auth()->check()) {
            return redirect()->route('login')->with('info', 'សូមចូលប្រើគណនី (Login) ដើម្បីបំពេញទម្រង់វាយតម្លៃនេះ។');
        }

        if (!$evalForm->is_active) {
            abort(403, 'This form is currently inactive.');
        }

        if ($evalForm->expires_at && $evalForm->expires_at->isPast()) {
            abort(403, 'This evaluation form has expired (ផុតកំណត់).');
        }

        // Check if already submitted using Hashing logic
        $hasAlreadySubmitted = false;
        if (auth()->check()) {
            foreach ($evalForm->teachers as $teacher) {
                $hash = Evaluation::generateHashedToken(
                    auth()->id(),
                    $teacher->id,
                    $evalForm->id,
                    $evalForm->academic_year_id
                );
                if (Evaluation::where('hashed_student_token', $hash)->exists()) {
                    $hasAlreadySubmitted = true;
                    break;
                }
            }
        }
        // Check response limit (Mathematically calculate unique participants)
        $teachersCountForLimit = max(1, $evalForm->teachers->count());
        $participantCount = ceil($evalForm->evaluations()->count() / $teachersCountForLimit);

        if ($evalForm->response_limit && $participantCount >= $evalForm->response_limit) {
            abort(403, 'ទម្រង់នេះបានទទួលមតិគ្រប់ចំនួនកំណត់ហើយ (Reached response limit: ' . $evalForm->response_limit . ')');
        }

        $teachersList = $evalForm->teachers->count() > 0
            ? $evalForm->teachers
            : Teacher::with('userInformation')->get();

        $teacherStats = DB::table('evaluations')
            ->join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
            ->select('evaluations.teacher_id', DB::raw('AVG(evaluation_scores.score) as avg_score'))
            ->groupBy('evaluations.teacher_id')
            ->get()
            ->pluck('avg_score', 'teacher_id');


        $teachers = $teachersList->map(function ($t) {
            $subjectName = $t->pivot && $t->pivot->subject_id
                ? (\App\Models\Educational\Structure\Subject::find($t->pivot->subject_id)->name ?? null)
                : null;

            return [
                'id' => $t->id,
                'name' => $t->userInformation->full_name ?? $t->code,
                'gender' => $t->userInformation->gender,
                'avatar' => $t->userInformation->avatar ? asset('storage/' . $t->userInformation->avatar) : null,
                'subject_name' => $subjectName,
                'global_avg' => round($teacherStats[$t->id] ?? 0, 2),
            ];
        });

        return Inertia::render('Educational/Evaluation/Public/EvaluationForm', [
            'data' => array_merge($evalForm->toArray(), [
                'teachers' => $teachers,
                'hasAlreadySubmitted' => $hasAlreadySubmitted,
            ])
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'form_id' => 'required|exists:evaluation_forms,id',
            'teacher_id' => 'required|exists:teachers,id',
            'scores' => 'required|array',
            'scores.*.criteria_id' => 'required|exists:evaluation_criteria,id',
            'scores.*.score' => 'required|integer|between:1,5',
        ]);

        $form = EvaluationForm::with(['teachers'])->withCount('teachers')->find($request->form_id);
        if ($form && $form->response_limit) {
            $teachersCount = max(1, $form->teachers_count);
            $currentParticipants = ceil($form->evaluations()->count() / $teachersCount);
            
            if ($currentParticipants >= $form->response_limit) {
                // Check if THIS student has already started this form (allow them to finish)
                $hasStarted = false;
                if (auth()->check()) {
                    foreach ($form->teachers as $teacher) {
                        $token = \App\Models\Educational\Evaluation\Evaluation::generateHashedToken(
                            auth()->id(), 
                            $teacher->id, 
                            $form->id, 
                            $form->academic_year_id
                        );
                        if (\App\Models\Educational\Evaluation\Evaluation::where('hashed_student_token', $token)->exists()) {
                            $hasStarted = true;
                            break;
                        }
                    }
                }

                if (!$hasStarted) {
                    return back()->with('error', 'ទម្រង់នេះបានទទួលមតិគ្រប់ចំនួនកំណត់ហើយ។ (Reached response limit)');
                }
            }
        }

        DB::transaction(function () use ($request) {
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
        });

        // Broadcast the event for real-time updates
        event(new \App\Events\Evaluation\EvaluationStored($request->form_id));

        return back()->with('success', 'Evaluation submitted successfully!');
    }
}
