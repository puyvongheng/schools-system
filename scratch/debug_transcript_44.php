<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->handle(Illuminate\Http\Request::capture());

use App\Models\Educational\Student\Student;
use App\Models\Educational\Score\Score;

$studentId = 44;
$student = Student::with(['enrollments.curriculum.curriculumSubjects.subject', 'userInformation'])->find($studentId);

if (!$student) {
    die("Student NOT FOUND");
}

echo "STUDENT: " . $student->userInformation->latin_first_name . " " . $student->userInformation->latin_last_name . " (" . $student->code . ")\n";

foreach ($student->enrollments as $enrollment) {
    echo "Enrollment ID: " . $enrollment->id . " | Curriculum ID: " . $enrollment->curriculum_id . "\n";
    if ($enrollment->curriculum) {
        echo "Curriculum Name: " . $enrollment->curriculum->name . "\n";
        foreach ($enrollment->curriculum->curriculumSubjects as $cs) {
            echo "  - [Subject ID: " . $cs->subject_id . "] " . ($cs->subject->name ?? 'N/A') . " | Credits: " . $cs->credit . "\n";
        }
    } else {
        echo "  - NO CURRICULUM ASSIGNED\n";
    }
}

echo "\nSCORES IN DATABASE:\n";
$scores = Score::with(['subject', 'semester.academicYear'])
    ->whereIn('student_enrollment_id', $student->enrollments->pluck('id'))
    ->get();

if ($scores->isEmpty()) {
    echo "  - NO SCORES FOUND FOR THIS STUDENT\n";
}

foreach ($scores as $score) {
    echo "  - Semester: " . ($score->semester->name ?? 'N/A') . " (" . ($score->semester->academicYear->name ?? 'N/A') . ")";
    echo " | Subject: [" . $score->subject_id . "] " . ($score->subject->name ?? 'N/A');
    echo " | Score: " . $score->score . "\n";
}
