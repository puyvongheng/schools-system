<?php

$filePath = 'e:\\laravel\\laravel _vue\\New folder\\myapp\\resources\\js\\Pages\\Educational\PublicRegister\\Register.vue';
$lines = file($filePath);
$newLines = [];
$obsoleteLabelsFound = 0;

foreach ($lines as $line) {
    $t = trim($line);
    // Generic matchers
    if (strpos($t, ':label="item.major_degree_level') !== false) {
        $obsoleteLabelsFound++;

        continue;
    }
    if (strpos($t, 'style="padding: 5px;"') !== false) {
        continue;
    }
    if (strpos($t, ':disabled="item.max_students') !== false) {
        continue;
    }
    if ($t === '>') {
        continue;
    }
    if (strpos($t, '</a-select-option>') !== false) {
        continue;
    }
    if (strpos($t, 'class="major-select-custom"') !== false) {
        continue;
    }
    if (strpos($t, 'a-divider') !== false && strpos($t, 'margin: 10px 0;') !== false) {
        continue;
    }

    $newLines[] = $line;
}

file_put_contents($filePath, implode('', $newLines));
echo "Cleanup complete. Found $obsoleteLabelsFound labels.\n";
