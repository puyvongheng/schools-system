<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Educational\Evaluation\Evaluation;
use Illuminate\Support\Facades\DB;

$teacherId = 4;
$academicYearId = 10;
$semesterId = 14;

$studentStatsQuery = Evaluation::join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
    ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
    ->where('evaluations.teacher_id', $teacherId)
    ->where(function($q) {
        $q->where('evaluation_forms.evaluator_type', 'student')
          ->orWhereNull('evaluation_forms.evaluator_type');
    })
    ->select(
        'evaluations.teacher_id',
        'evaluations.form_id',
        DB::raw('COUNT(DISTINCT evaluations.id) as student_response_count'),
        DB::raw('AVG(evaluation_scores.score) as student_avg')
    );

if ($academicYearId) $studentStatsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
if ($semesterId) $studentStatsQuery->where('evaluation_forms.semester_id', $semesterId);

$studentStats = $studentStatsQuery->groupBy('evaluations.teacher_id', 'evaluations.form_id')
    ->having('student_response_count', '>=', 1)
    ->get();

echo "Student Stats rows: " . $studentStats->count() . "\n";
foreach($studentStats as $s) {
    echo "- Teacher: " . $s->teacher_id . " | Form: " . $s->form_id . " | Count: " . $s->student_response_count . " | Avg: " . $s->student_avg . "\n";
}
