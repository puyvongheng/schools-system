<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Educational\Evaluation\Evaluation;
use App\Models\Educational\Teacher\Teacher;
use Illuminate\Support\Facades\DB;

$academicYearId = 10;
$semesterId = 14;
$facultyId = null;

$studentStatsQuery = Evaluation::join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
    ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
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

$managementStatsQuery = Evaluation::join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
    ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
    ->where('evaluation_forms.evaluator_type', 'management')
    ->select(
        'evaluations.teacher_id',
        DB::raw('COUNT(DISTINCT evaluations.id) as management_response_count'),
        DB::raw('AVG(evaluation_scores.score) as management_avg')
    );

if ($academicYearId) $managementStatsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
if ($semesterId) $managementStatsQuery->where('evaluation_forms.semester_id', $semesterId);

$studentStats = $studentStatsQuery->groupBy('evaluations.teacher_id', 'evaluations.form_id')
    ->having('student_response_count', '>=', 1)
    ->get();
    
$managementStats = $managementStatsQuery->groupBy('evaluations.teacher_id')->get()->keyBy('teacher_id');

$teacherIds = $studentStats->pluck('teacher_id')->merge($managementStats->keys())->unique()->toArray();
$formIds = $studentStats->pluck('form_id')->unique()->toArray();

$teachers = Teacher::with(['userInformation'])->whereIn('id', $teacherIds)->get()->keyBy('id');
$forms = \App\Models\Educational\Evaluation\EvaluationForm::with(['generation', 'studyShift', 'majorDegreeLevel.major.department', 'teachers' => function($q) use ($teacherIds) {
    $q->whereIn('teacher_id', $teacherIds);
}])->whereIn('id', $formIds)->get()->keyBy('id');

$subjectIds = collect();
foreach ($studentStats as $s) {
    $f = $forms->get($s->form_id);
    if ($f) {
        $pivot = $f->teachers->where('id', $s->teacher_id)->first();
        if ($pivot && $pivot->pivot->subject_id) {
            $subjectIds->push($pivot->pivot->subject_id);
        }
    }
}
$subjects = \App\Models\Educational\Structure\Subject::whereIn('id', $subjectIds->unique()->toArray())->get()->keyBy('id');

$rankedTeachers = collect();

foreach ($studentStats as $s) {
    if ($s->teacher_id != 4) continue; // Only check teacher 4
    
    $t = $teachers->get($s->teacher_id);
    $f = $forms->get($s->form_id);
    
    $subjectName = 'N/A';
    if ($f) {
        $pivot = $f->teachers->where('id', $s->teacher_id)->first();
        if ($pivot && $pivot->pivot->subject_id) {
            $subj = $subjects->get($pivot->pivot->subject_id);
            if ($subj) $subjectName = $subj->name;
        }
    }

    $formLimit = $f ? $f->response_limit : 0;
    
    $rankedTeachers->push([
        'id' => $s->teacher_id . '-' . $s->form_id,
        'teacher_id' => $s->teacher_id,
        'form_id' => $s->form_id,
        'subject' => $subjectName,
        'generation' => $f && $f->generation ? $f->generation->name : 'N/A',
        'year_level' => $f && $f->year_level ? $f->year_level : 'N/A',
        'study_shift' => $f && $f->studyShift ? $f->studyShift->name : 'N/A',
    ]);
}

foreach($rankedTeachers as $rt) {
    echo "Row: " . json_encode($rt, JSON_UNESCAPED_UNICODE) . "\n";
}
