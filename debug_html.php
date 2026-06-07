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
$html = view('Educational.exports.teacher_analysis', ['data' => $data, 'semester' => 1])->render();
file_put_contents('test_export.html', $html);
