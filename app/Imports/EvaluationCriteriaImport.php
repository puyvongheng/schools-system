<?php

namespace App\Imports;

use App\Models\Educational\Evaluation\EvaluationCriteria;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithUpserts;

class EvaluationCriteriaImport implements ToModel, WithHeadingRow, WithUpserts
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        if (empty($row['code'])) {
            return null;
        }

        return new EvaluationCriteria([
            'code'     => (string)$row['code'],
            'question' => $row['question'],
            'is_active' => strtolower($row['status'] ?? 'active') === 'active',
        ]);
    }

    /**
     * @return string|array
     */
    public function uniqueBy()
    {
        return 'code';
    }
}
