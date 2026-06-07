<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$controller = new \App\Http\Controllers\Educational\Evaluation\Reports\TeacherRankingReportController();
$data = $controller->getComputedTeacherRankings(null, null, null);

$teacherId = 4; // Use teacher 4 for testing
foreach($data as $teacher) {
    if ($teacher['id'] == $teacherId) {
        print_r($teacher);
        break;
    }
}
