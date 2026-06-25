<?php

$filePath = 'e:\\laravel\\laravel _vue\\New folder\\myapp\\resources\\js\\Pages\\Educational\\PublicRegister\\Register.vue';
$content = file_get_contents($filePath);

// Add imports
$importPattern = '/import Step0Account from \'.\/components\/Step0Account.vue\';/';
$importReplacement = "import Step0Account from './components/Step0Account.vue';\n    import Step1Personal from './components/Step1Personal.vue';";
$content = preg_replace($importPattern, $importReplacement, $content);

// Replace Step 0
$step0Pattern = '/<div v-if="current === 0">.*?<Captcha @verified="onCaptchaVerified" @failed="onCaptchaFailed" \/>\s*<\/a-row>\s*<\/div>/s';
$step0Replacement = '<div v-if="current === 0">
                            <Step0Account 
                                :form="form" 
                                @captcha-verified="onCaptchaVerified" 
                                @captcha-failed="onCaptchaFailed" 
                            />
                        </div>';
$content = preg_replace($step0Pattern, $step0Replacement, $content);

// Replace Step 1
$step1Pattern = '/<div v-if="current === 1">\s*<a-row :gutter="\[24, 24\]">\s*<!-- 🖼️ LEFT COLUMN: AVATAR CARD -->.*?<\/a-form-item>\s*<\/a-col>\s*<\/a-row>\s*<\/a-col>\s*<\/a-row>\s*<\/div>/s';
$step1Replacement = '<div v-if="current === 1">
                            <Step1Personal :form="form" :avatarPreview="avatarPreview" />
                        </div>';
$content = preg_replace($step1Pattern, $step1Replacement, $content);

file_put_contents($filePath, $content);
echo 'Steps 0 and 1 integrated successfully.';
