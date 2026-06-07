<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$request = new \Illuminate\Http\Request();
$request->merge([
    'academic_year_id' => 10,
    'generation_id' => 7,
    'major_degree_level_id' => 41,
    'semester_id' => 14,
    'shift_id' => 5,
    'subject_id' => 132,
    'year_level' => 4
]);

$controller = new \App\Http\Controllers\Educational\Score\ScoreController();

try {
    $response = $controller->excel($request);
    echo "Export generated successfully. Response type: " . get_class($response) . "\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n" . $e->getTraceAsString();
}
