<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;

try {
    if (Schema::hasTable('study_shifts')) {
        Schema::rename('study_shifts', 'academic_study_shifts');
        echo "SUCCESS: study_shifts table renamed to academic_study_shifts.\n";
    } else {
        echo "WARNING: study_shifts table does not exist.\n";
    }
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
