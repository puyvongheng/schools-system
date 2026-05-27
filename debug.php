<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Educational\Evaluation\Evaluation;

$academicYearId = 10;
$semesterId = 14;

$c = Evaluation::join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
    ->join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
    ->where('evaluation_forms.academic_year_id', $academicYearId)
    ->where('evaluation_forms.semester_id', $semesterId)
    ->where(function($q) {
        $q->where('evaluation_forms.evaluator_type', 'student')
          ->orWhereNull('evaluation_forms.evaluator_type');
    })
    ->count();

echo "Student Evals with Scores: $c\n";
