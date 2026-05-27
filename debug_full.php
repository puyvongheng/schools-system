<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Http\Request;
use App\Http\Controllers\Educational\Evaluation\TeacherPerformanceController;
use App\Models\User;

// Login as first admin to bypass auth issue
auth()->login(User::first());

$controller = new TeacherPerformanceController();
$request = Request::create('/evaluation/reports/rankings', 'GET', [
    'academic_year_id' => 10,
    'semester_id' => 14,
]);

// We need to simulate the getRankedTeachers closure logic.
$method = new ReflectionMethod(TeacherPerformanceController::class, 'teacherRanking');
$method->setAccessible(true);
$response = $method->invoke($controller, $request);

$props = $response->toResponse($request)->original->getData()['page']['props'];
$deferredFn = $props['rankedTeachers']->callback;
$rankedTeachers = $deferredFn();

$teacher4Rows = collect($rankedTeachers)->where('teacher_id', 4)->values();
echo "Teacher 4 Rows count: " . $teacher4Rows->count() . "\n";
foreach($teacher4Rows as $r) {
    echo "Row ID: " . $r['id'] . " | Subject: " . $r['subject'] . "\n";
}
