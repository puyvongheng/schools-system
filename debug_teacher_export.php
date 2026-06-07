<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Teacher needs to be authenticated for getTeacher().
// Let's find a teacher user and act as them.
$teacher = \App\Models\Educational\Teacher\Teacher::first();
if (!$teacher) {
    die("No teacher found\n");
}
$user = \App\Models\User::find($teacher->user_id);
if (!$user) {
    die("No user for teacher\n");
}
\Illuminate\Support\Facades\Auth::login($user);

$request = new \Illuminate\Http\Request();
$request->merge([
    'format' => 'xlsx',
    // Mock whatever parameters are needed. It will fallback to the first curriculum subject.
]);

$controller = new \App\Http\Controllers\Teacher\TeacherPortalController();

try {
    $response = $controller->exportScores($request);
    echo "Export generated successfully. Response type: " . get_class($response) . "\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n" . $e->getTraceAsString();
}
