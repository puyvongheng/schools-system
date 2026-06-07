<?php

$file = 'app/Http/Controllers/Educational/Score/MajorTotalScoreController.php';
$content = file_get_contents($file);

// 1. Remove ->whereIn('scores.semester_id', $semesterIds)
$content = preg_replace('/->whereIn\(\'scores\.semester_id\',\s*\$semesterIds\)/', '', $content);

// 2. Remove ->whereIn('semester_id', $semesterIds)
$content = preg_replace('/->whereIn\(\'semester_id\',\s*\$semesterIds\)/', '', $content);

// 3. Remove ->where('semester_id', $request->semester_id)
$content = preg_replace('/->where\(\'semester_id\',\s*\$request->semester_id\)/', '', $content);

// 4. Remove ->where('semester_id', $cur->semester_id)
$content = preg_replace('/->where\(\'semester_id\',\s*\$cur->semester_id\)/', '', $content);

// 5. Remove ->where('semester_id', $semesterId)  (not strictly safe if it's on curriculum, but let's see. Wait, in Score query.)
// I'll manually check the others.

file_put_contents($file, $content);
echo "Replacements done.";
