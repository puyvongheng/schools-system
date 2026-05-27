<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\Educational\Teacher\Teacher;

$academicYearId = 10;
$semesterId = 14;

// 1. Overall Student Stats grouped by Teacher only
$studentStatsQuery = DB::table('evaluations')
    ->join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
    ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
    ->where(function($q) {
        $q->where('evaluation_forms.evaluator_type', 'student')
          ->orWhereNull('evaluation_forms.evaluator_type');
    })
    ->select(
        'evaluations.teacher_id',
        DB::raw('COUNT(DISTINCT evaluations.id) as student_response_count'),
        DB::raw('AVG(evaluation_scores.score) as student_avg')
    );

if ($academicYearId) {
    $studentStatsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
}
if ($semesterId) {
    $studentStatsQuery->where('evaluation_forms.semester_id', $semesterId);
}

$studentStats = $studentStatsQuery->groupBy('evaluations.teacher_id')->get()->keyBy('teacher_id');

// 2. Fetch all assigned forms for these teachers
// We also need to get teachers who are assigned but have 0 responses?
// Let's get ALL assigned teachers for this term!
$assignedTeachersQuery = DB::table('evaluation_form_teachers')
    ->join('evaluation_forms', 'evaluation_form_teachers.form_id', '=', 'evaluation_forms.id')
    ->select('evaluation_form_teachers.teacher_id')
    ->distinct();

if ($academicYearId) {
    $assignedTeachersQuery->where('evaluation_forms.academic_year_id', $academicYearId);
}
if ($semesterId) {
    $assignedTeachersQuery->where('evaluation_forms.semester_id', $semesterId);
}

$assignedTeacherIds = $assignedTeachersQuery->pluck('teacher_id');

$managementStatsQuery = DB::table('evaluations')
    ->join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
    ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
    ->where('evaluation_forms.evaluator_type', 'management')
    ->select(
        'evaluations.teacher_id',
        DB::raw('COUNT(DISTINCT evaluations.id) as management_response_count'),
        DB::raw('AVG(evaluation_scores.score) as management_avg')
    );

if ($academicYearId) {
    $managementStatsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
}
if ($semesterId) {
    $managementStatsQuery->where('evaluation_forms.semester_id', $semesterId);
}

$managementStats = $managementStatsQuery->groupBy('evaluations.teacher_id')->get()->keyBy('teacher_id');

$allTeacherIds = $assignedTeacherIds->merge($managementStats->keys())->unique()->toArray();

$teachers = Teacher::with(['userInformation'])->whereIn('id', $allTeacherIds)->get()->keyBy('id');

// Fetch all forms for these teachers in this term
$formsQuery = \App\Models\Educational\Evaluation\EvaluationForm::with(['generation', 'studyShift', 'majorDegreeLevel.major.department', 'teachers' => function($q) use ($allTeacherIds) {
    $q->whereIn('teacher_id', $allTeacherIds);
}])->whereHas('teachers', function($q) use ($allTeacherIds) {
    $q->whereIn('teacher_id', $allTeacherIds);
});
if ($academicYearId) $formsQuery->where('academic_year_id', $academicYearId);
if ($semesterId) $formsQuery->where('semester_id', $semesterId);
$forms = $formsQuery->get();

$rankedTeachers = collect();

foreach ($allTeacherIds as $tId) {
    if ($tId != 4) continue; // Just debug Teacher 4
    
    $t = $teachers->get($tId);
    if (!$t) continue;

    $sStat = $studentStats->get($tId);
    $mStat = $managementStats->get($tId);

    $studentAvg = $sStat ? (float)$sStat->student_avg : 0;
    $studentResponses = $sStat ? (int)$sStat->student_response_count : 0;
    $managementAvg = $mStat ? (float)$mStat->management_avg : 0;

    // Averages logic
    if ($studentAvg > 0 && $managementAvg > 0) {
        $avg = ($studentAvg * 3 + $managementAvg * 5) / 8;
    } elseif ($studentAvg > 0) {
        $avg = $studentAvg;
    } elseif ($managementAvg > 0) {
        $avg = $managementAvg;
    } else {
        $avg = 0;
    }

    // Collect info from assigned forms
    $teacherForms = $forms->filter(function($f) use ($tId) {
        return $f->teachers->contains('id', $tId);
    });

    $subjects = [];
    $generations = [];
    $yearLevels = [];
    $studyShifts = [];
    $studentLimit = 0;

    foreach ($teacherForms as $f) {
        $pivot = $f->teachers->where('id', $tId)->first()->pivot;
        if ($pivot && $pivot->subject_id) {
            $subj = \App\Models\Educational\Structure\Subject::find($pivot->subject_id);
            if ($subj) $subjects[] = $subj->name;
        }
        if ($f->generation) $generations[] = $f->generation->name;
        if ($f->year_level) $yearLevels[] = $f->year_level;
        if ($f->studyShift) $studyShifts[] = $f->studyShift->name;
        
        $studentLimit += $f->response_limit;
    }

    $rankedTeachers->push([
        'id' => $tId,
        'name' => $t->userInformation->full_name ?? $t->code,
        'subject' => count($subjects) ? implode(', ', array_unique($subjects)) : 'N/A',
        'generation' => count($generations) ? implode(', ', array_unique($generations)) : 'N/A',
        'year_level' => count($yearLevels) ? implode(', ', array_unique($yearLevels)) : 'N/A',
        'study_shift' => count($studyShifts) ? implode(', ', array_unique($studyShifts)) : 'N/A',
        'student_response_count' => $studentResponses,
        'student_limit' => $studentLimit,
        'student_avg' => round($studentAvg, 2),
        'management_avg' => round($managementAvg, 2),
        'avg_score' => round($avg, 2),
    ]);
}

foreach($rankedTeachers as $r) {
    echo json_encode($r, JSON_UNESCAPED_UNICODE) . "\n";
}
