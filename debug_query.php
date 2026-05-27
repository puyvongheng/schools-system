<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\Educational\Teacher\Teacher;

$academicYearId = 10;
$semesterId = 14;

$studentStatsQuery = DB::table('evaluation_form_teachers')
    ->join('evaluation_forms', 'evaluation_form_teachers.form_id', '=', 'evaluation_forms.id')
    ->leftJoin('evaluations', function($join) {
        $join->on('evaluations.form_id', '=', 'evaluation_forms.id')
             ->on('evaluations.teacher_id', '=', 'evaluation_form_teachers.teacher_id');
    })
    ->leftJoin('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
    ->where(function($q) {
        $q->where('evaluation_forms.evaluator_type', 'student')
          ->orWhereNull('evaluation_forms.evaluator_type');
    })
    ->select(
        'evaluation_form_teachers.teacher_id',
        'evaluation_form_teachers.form_id',
        DB::raw('COUNT(DISTINCT evaluations.id) as student_response_count'),
        DB::raw('AVG(evaluation_scores.score) as student_avg')
    );

if ($academicYearId) {
    $studentStatsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
}
if ($semesterId) {
    $studentStatsQuery->where('evaluation_forms.semester_id', $semesterId);
}

$studentStats = $studentStatsQuery->groupBy('evaluation_form_teachers.teacher_id', 'evaluation_form_teachers.form_id')->get();

$teacher4Stats = $studentStats->where('teacher_id', 4);
echo "Teacher 4 forms: " . $teacher4Stats->count() . "\n";
foreach($teacher4Stats as $s) {
    echo "- Form: " . $s->form_id . " | Responses: " . $s->student_response_count . " | Avg: " . $s->student_avg . "\n";
}
