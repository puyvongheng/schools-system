<?php
$studentGroups = [['name' => 'A']];
foreach($studentGroups as &$g) { $g['type'] = 'student'; }

$managementGroups = [['name' => 'B']];
foreach($managementGroups as &$g) { $g['type'] = 'management'; }

$allGroups = array_merge($studentGroups, $managementGroups);
print_r($allGroups);
