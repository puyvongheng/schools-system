<?php
$filePath = 'e:\\laravel\\laravel _vue\\New folder\\myapp\\resources\\js\\Pages\\Educational\\PublicRegister\\Register.vue';
$content = file_get_contents($filePath);

// Add imports
$importPattern = '/import Step1Personal from \'.\/components\/Step1Personal.vue\';/';
$importReplacement = "import Step1Personal from './components/Step1Personal.vue';\n    import Step2FamilyAndDoc from './components/Step2FamilyAndDoc.vue';\n    import Step3Curriculum from './components/Step3Curriculum.vue';";
$content = preg_replace($importPattern, $importReplacement, $content);

// Replace Step 2 Content
$startStr = '<div v-if="current === 2">';
$endStr = '<div v-if="current === 3">';

$startPos = strpos($content, $startStr);
$endPos = strpos($content, $endStr, $startPos);

if ($startPos !== false && $endPos !== false) {
    $before = substr($content, 0, $startPos);
    $after = substr($content, $endPos);
    
    $replacement = '<div v-if="current === 2">
                            <Step2FamilyAndDoc 
                                :form="form" 
                                :existingData="props.existingData" 
                                :previewIdentityCard="previewIdentityCard" 
                                :previewHighSchoolDiploma="previewHighSchoolDiploma" 
                            />
                            <Step3Curriculum 
                                :form="form" 
                                :dropdowns="dropdowns" 
                                v-model:selectedDegreeId="selectedDegreeId" 
                                :groupedCurriculums="groupedCurriculums" 
                            />
                        </div>

                  ';
                  
    $newContent = $before . $replacement . $after;
    file_put_contents($filePath, $newContent);
    echo "Step 2 integrated successfully.\n";
} else {
    echo "Could not find start or end positions.\n";
}
