<?php
$file = 'E:\laravel\laravel _vue\New folder\myapp\app\Http\Controllers\Educational\Evaluation\TeacherPerformanceController.php';
$content = file_get_contents($file);

$pattern = "/\\\$evaluationsQuery = Evaluation::where\('teacher_id', \\\$teacher->id\)\s+->with\(\['scores\.criteria', 'form\.academicYear', 'form\.semester'\]\);/m";

$replacement = "\$evaluationsQuery = Evaluation::where('teacher_id', \$teacher->id)\n            ->with(['scores.criteria', 'form.academicYear', 'form.semester', 'form.majorDegreeLevel.major', 'form.teachers', 'form.studyShift']);";

$content = preg_replace($pattern, $replacement, $content);
file_put_contents($file, $content);
echo "Replaced!";
