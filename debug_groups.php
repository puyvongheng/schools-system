<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$teacher = \App\Models\Educational\Teacher\Teacher::find(4);
$controller = new \App\Http\Controllers\Educational\Evaluation\Reports\TeacherAnalysisReportController();
$request = new \Illuminate\Http\Request();
$request->merge(['academic_year_id' => null, 'semester_id' => null]);
$data = $controller->getTeacherData($request, $teacher, false);
echo "Student Groups: " . count($data['studentMatrixGroups']) . "\n";
echo "Management Groups: " . count($data['managementMatrixGroups']) . "\n";
