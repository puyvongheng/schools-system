<?php
$studentGroups = [['name' => 'Student1']];
foreach($studentGroups as &$g) { $g['type'] = 'student'; }
// $g is now a reference to $studentGroups[0]

$managementGroups = [['name' => 'Management1']];
foreach($managementGroups as &$g) { $g['type'] = 'management'; }
// The first iteration of this loop does: $g = $managementGroups[0]
// This OVERWRITES $studentGroups[0] with the value of $managementGroups[0]!!

print_r($studentGroups);
print_r($managementGroups);
