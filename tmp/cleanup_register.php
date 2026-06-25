<?php

$filePath = 'e:\\laravel\\laravel _vue\\New folder\\myapp\\resources\\js\\Pages\\Educational\\PublicRegister\\Register.vue';
$lines = file($filePath);

$toDelete = range(165, 185); // 0-indexed: line 166 (index 165) to line 186 (index 185)

$newLines = [];
foreach ($lines as $idx => $line) {
    if (in_array($idx, $toDelete)) {
        continue;
    }
    $newLines[] = $line;
}

file_put_contents($filePath, implode('', $newLines));
echo 'Cleanup successful';
