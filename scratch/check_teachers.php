<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->handle(Illuminate\Http\Request::capture());

use App\Models\Educational\Evaluation\EvaluationForm;

$forms = EvaluationForm::with('teachers.userInformation')->get();
foreach ($forms as $form) {
    echo "Form: " . $form->title . "\n";
    echo "Teachers Count: " . $form->teachers->count() . "\n";
    foreach ($form->teachers as $teacher) {
        echo " - " . ($teacher->userInformation->full_name ?? 'No Name') . "\n";
    }
}
