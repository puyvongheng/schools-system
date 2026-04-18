<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->handle(Illuminate\Http\Request::capture());

use App\Models\Educational\Student\Student;
use App\Models\Educational\Score\Score;

$studentId = 44;
$student = Student::with(['enrollments.curriculum.curriculumSubjects.subject'])->find($studentId);

echo "SCORES DETAIL FOR STUDENT 44:\n";
$scores = Score::with(['subject', 'semester'])
    ->whereIn('student_enrollment_id', $student->enrollments->pluck('id'))
    ->get();

foreach ($scores as $score) {
    echo "ID: " . $score->id . " | Enrollment: " . $score->student_enrollment_id;
    echo " | Subject: " . $score->subject->name;
    echo " | Semester: " . $score->semester->name . "\n";
}
