<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== CATEGORIES ===" . PHP_EOL;
$cats = \App\Models\Educational\Evaluation\EvaluationCategory::withCount('criteria')->get();
echo "Total categories: " . $cats->count() . PHP_EOL;
foreach ($cats as $c) {
    echo "  ID:{$c->id} | is_active:{$c->is_active} | criteria_count:{$c->criteria_count} | name:" . substr($c->name,0,50) . PHP_EOL;
}

echo PHP_EOL . "=== CRITERIA ===" . PHP_EOL;
$totalCriteria = \App\Models\Educational\Evaluation\EvaluationCriteria::count();
echo "Total criteria rows: " . $totalCriteria . PHP_EOL;

$sample = \App\Models\Educational\Evaluation\EvaluationCriteria::select('id','category_id','code','is_active')->take(5)->get();
foreach ($sample as $r) {
    echo "  criteria_id:{$r->id} | category_id:{$r->category_id} | code:{$r->code} | is_active:{$r->is_active}" . PHP_EOL;
}

echo PHP_EOL . "=== HAVING QUERY TEST ===" . PHP_EOL;
$result = \App\Models\Educational\Evaluation\EvaluationCategory::withCount('criteria')
    ->where('is_active', true)
    ->having('criteria_count', '>', 0)
    ->get();
echo "Categories with criteria_count > 0: " . $result->count() . PHP_EOL;
foreach ($result as $c) {
    echo "  ID:{$c->id} | criteria_count:{$c->criteria_count}" . PHP_EOL;
}
