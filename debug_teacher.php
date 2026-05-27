<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Evaluation\EvaluationForm;
use App\Models\Educational\Structure\Subject;

$teacher = Teacher::find(4);

$forms = EvaluationForm::with(['studyShift', 'teachers' => function($q) use ($teacher) {
    $q->where('teacher_id', $teacher->id);
}])->whereHas('teachers', function($q) use ($teacher) {
    $q->where('teacher_id', $teacher->id);
})->get();

foreach($forms as $f) {
    $pivot = $f->teachers->first()->pivot;
    $subjectName = 'N/A';
    if ($pivot && $pivot->subject_id) {
        $subjectName = Subject::find($pivot->subject_id)->name ?? 'Unknown';
    }

    echo "- Form: " . $f->id . " | Subj: " . $subjectName . " | Shift: " . ($f->studyShift->name ?? 'N/A') . "\n";
}
