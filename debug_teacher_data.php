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

$studentGroups = $data['studentMatrixGroups'] ?? [];
foreach($studentGroups as &$g) { $g['type'] = 'student'; }
$managementGroups = $data['managementMatrixGroups'] ?? [];
foreach($managementGroups as &$g) { $g['type'] = 'management'; }

$allGroups = array_merge($studentGroups, $managementGroups);

foreach($allGroups as $group) {
    echo "Group Type: " . ($group['type'] ?? 'unknown') . "\n";
    echo "Rows Count: " . count($group['rows'] ?? []) . "\n";
}
