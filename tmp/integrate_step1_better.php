<?php
$filePath = 'e:\\laravel\\laravel _vue\\New folder\\myapp\\resources\\js\\Pages\\Educational\\PublicRegister\\Register.vue';
$content = file_get_contents($filePath);

$startStr = '<div v-if="current === 1">';
$endStr = '<div v-if="current === 2">';

$startPos = strpos($content, $startStr);
$endPos = strpos($content, $endStr, $startPos);

if ($startPos !== false && $endPos !== false) {
    $before = substr($content, 0, $startPos);
    $after = substr($content, $endPos);
    
    $replacement = '<div v-if="current === 1">
                            <Step1Personal :form="form" :avatarPreview="avatarPreview" />
                        </div>

                  ';
                  
    $newContent = $before . $replacement . $after;
    file_put_contents($filePath, $newContent);
    echo "Step 1 integrated successfully.";
} else {
    echo "Could not find start or end positions.";
}
