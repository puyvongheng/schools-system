<?php

namespace App\Http\Controllers\Educational\Evaluation;

use App\Http\Controllers\Controller;
use App\Models\Educational\Evaluation\Evaluation;
use App\Models\Educational\Evaluation\EvaluationForm;
use App\Models\Educational\Evaluation\EvaluationScore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FakeEvaluationController extends Controller
{
    /**
     * Generate fake evaluation data for a given form.
     * Fills up to response_limit evaluations per teacher with random scores.
     */
    public function generate(Request $request, EvaluationForm $form)
    {
        if (! app()->environment('local')) {
            abort(403, 'This action is only allowed in local environment.');
        }

        // Only allow in non-production or for admins
        if (! auth()->user()?->can('evaluations.evaluationforms.create')) {
            abort(403, 'ត្រូវការសិទ្ធិ (Permission required)');
        }

        $form->load(['teachers', 'criteria']);
        $teachers = $form->teachers;
        $criteria = $form->criteria;
        $limit = $form->response_limit ?? 10;
        $maxScore = $form->settings['max_score'] ?? 5;

        if ($teachers->isEmpty()) {
            return back()->with('error', 'Form នេះមិនទាន់មានគ្រូណាមួយទេ! (No teachers assigned)');
        }

        if ($criteria->isEmpty()) {
            return back()->with('error', 'Form នេះមិនទាន់មានលក្ខណៈវិនិច្ឆ័យ (criteria) ណាមួយទេ!');
        }

        $totalCreated = 0;

        DB::transaction(function () use ($form, $teachers, $criteria, $limit, $maxScore, &$totalCreated) {
            foreach ($teachers as $teacher) {
                // Count existing evaluations for this teacher in this form
                $existingCount = Evaluation::withoutGlobalScopes()
                    ->where('form_id', $form->id)
                    ->where('teacher_id', $teacher->id)
                    ->count();

                $toCreate = max(0, $limit - $existingCount);

                for ($i = 0; $i < $toCreate; $i++) {
                    // Generate a unique fake token so there are no duplicates
                    $fakeToken = hash('sha256', 'FAKE_'.$form->id.'_'.$teacher->id.'_'.$i.'_'.uniqid());

                    // Skip if hash somehow already exists
                    if (Evaluation::withoutGlobalScopes()->where('hashed_student_token', $fakeToken)->exists()) {
                        continue;
                    }

                    $evaluation = Evaluation::withoutGlobalScopes()->create([
                        'form_id' => $form->id,
                        'teacher_id' => $teacher->id,
                        'good_points' => $this->randomKhmerGoodPoints(),
                        'improvements' => $this->randomKhmerImprovements(),
                        'hashed_student_token' => $fakeToken,
                        'is_anonymous' => true,
                    ]);

                    // Create scores for each criterion with a weighted-random score
                    foreach ($criteria as $criterion) {
                        EvaluationScore::create([
                            'evaluation_id' => $evaluation->id,
                            'criteria_id' => $criterion->id,
                            'score' => $this->weightedRandomScore($maxScore),
                        ]);
                    }

                    $totalCreated++;
                }
            }
        });

        return back()->with('success', "✅ បានបង្កើតទិន្នន័យក្លែងក្លាយចំនួន {$totalCreated} ការវាយតម្លៃ (Fake evaluations created: {$totalCreated})");
    }

    /**
     * Delete all fake evaluations for a form (tokens starting with FAKE pattern).
     * Since we use random uniqid we can't easily detect them — instead,
     * this clears ALL evaluations from the form (dev/testing only).
     */
    public function clear(EvaluationForm $form)
    {
        if (! app()->environment('local')) {
            abort(403, 'This action is only allowed in local environment.');
        }

        if (! auth()->user()?->can('evaluations.evaluationforms.delete')) {
            abort(403, 'ត្រូវការសិទ្ធិ (Permission required)');
        }

        $count = Evaluation::withoutGlobalScopes()
            ->where('form_id', $form->id)
            ->count();

        Evaluation::withoutGlobalScopes()
            ->where('form_id', $form->id)
            ->each(function ($e) {
                $e->scores()->delete();
                $e->delete();
            });

        return back()->with('success', "🗑 បានលុបការវាយតម្លៃចំនួន {$count} ចេញ (Cleared {$count} evaluations from this form)");
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Weighted-random score: favors higher scores (3–5) for realistic data.
     */
    private function weightedRandomScore(int $max = 5): int
    {
        // Weight: 1=5%, 2=10%, 3=20%, 4=35%, 5=30%  (for max=5)
        $weights = [1 => 5, 2 => 10, 3 => 20, 4 => 35, 5 => 30];

        // Scale to actual max
        if ($max !== 5) {
            // For other max values use uniform random
            return rand(max(1, $max - 2), $max);
        }

        $rand = rand(1, 100);
        $cumulative = 0;
        foreach ($weights as $score => $weight) {
            $cumulative += $weight;
            if ($rand <= $cumulative) {
                return $score;
            }
        }

        return $max;
    }

    private function randomKhmerGoodPoints(): string
    {
        $options = [
            'គ្រូបង្រៀនពន្យល់បានច្បាស់លាស់ និងងាយយល់',
            'មេរៀនមានភាពជាក់ស្ដែង និងទាក់ទងជីវភាពប្រចាំថ្ងៃ',
            'គ្រូផ្ដល់ឱ្យការអំពាវនាវ និងការលើកទឹកចិត្តដល់និស្សិត',
            'បង្រៀនបានច្បាស់ ហើយតែងតែឆ្លើយសំណួររបស់និស្សិត',
            'គ្រូចំណាយពេលក្រៅម៉ោងជួយនិស្សិត',
            'ការបង្រៀនមានលំដាប់ច្បាស់ណាស់',
            'គ្រូប្រើឧបករណ៍ជំនួយ ហើយធ្វើឱ្យមេរៀនគួរអោយចាប់អារម្មណ៍',
        ];

        return $options[array_rand($options)];
    }

    private function randomKhmerImprovements(): string
    {
        $options = [
            'សូមបន្ថែមលំហាត់ជាច្រើនដើម្បីឱ្យយើងអាចអនុវត្ត',
            'ចង់ឱ្យគ្រូចំណាយពេលក្នុងការពន្យល់ជំហ៊ានម្ដងទៀត',
            'ចង់ឱ្យមានការប្រើ Slide ច្រើនជាងនេះ',
            'ចង់ឱ្យគ្រូចេះប្រើ Visual Aid ក្នុងការបង្រៀន',
            'ចង់ឱ្យគ្រូស្ថិតក្នុងថ្នាក់ចំនួនម៉ោងតាមតារាងពេលវេលា',
            '',
            '',
        ];

        return $options[array_rand($options)];
    }
}
