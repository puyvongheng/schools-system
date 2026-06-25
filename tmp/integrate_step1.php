<?php

$filePath = 'e:\\laravel\\laravel _vue\\New folder\\myapp\\resources\\js\\Pages\\Educational\\PublicRegister\\Register.vue';
$content = file_get_contents($filePath);

// Replace Step 1 from <div v-if="current === 1"> to <div v-if="current === 2">
$step1Pattern = '/<div v-if="current === 1">.*?<\/div>\s*<div v-if="current === 2">/s';
$step1Replacement = '<div v-if="current === 1">
                            <Step1Personal :form="form" :avatarPreview="avatarPreview" />
                        </div>

                  <div v-if="current === 2">';
$content = preg_replace($step1Pattern, $step1Replacement, $content);

file_put_contents($filePath, $content);
echo 'Step 1 integrated successfully.';
