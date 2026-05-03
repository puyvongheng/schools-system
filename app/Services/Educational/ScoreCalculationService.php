<?php

namespace App\Services\Educational;

use App\Models\Educational\Score\ScoreFormula;
use Illuminate\Support\Collection;

class ScoreCalculationService
{
    /**
     * Calculate total score based on a formula string and scores collection.
     * 
     * @param string $formulaStr e.g. "attendance*0.1 + midterm*0.3 + final*0.6"
     * @param Collection $scores Keyed by score type name (lowercase)
     * @return float
     */
    public function calculate(string $formulaStr, Collection $scores): float
    {
        // 1. Prepare values map (e.g. ['attendance' => 10, 'midterm' => 80, ...])
        $variables = $scores->mapWithKeys(function ($val, $key) {
            return [strtolower($key) => (float)$val];
        })->toArray();

        // 2. Replace variables in formula string
        $expression = $formulaStr;
        foreach ($variables as $var => $value) {
            // Use regex to replace whole words only (to avoid 'attendance' replacing 'att')
            $expression = preg_replace('/\b' . preg_quote($var, '/') . '\b/', (string)$value, $expression);
        }

        // 3. Basic security check: only allow numbers and math operators
        if (preg_replace('/[0-9\+\-\*\/\.\(\)\s]/', '', $expression) !== '') {
            return 0.0;
        }

        // 4. Evaluate expression safely
        try {
            // Using a simple eval-like approach for basic math
            // For production, consider using a math expression parser library like 'math-php' or 'symfony/expression-language'
            $result = eval("return {$expression};");
            return (float)($result ?? 0);
        } catch (\Throwable $e) {
            return 0.0;
        }
    }
}
