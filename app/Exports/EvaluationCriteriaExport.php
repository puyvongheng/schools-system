<?php

namespace App\Exports;

use App\Models\Educational\Evaluation\EvaluationCriteria;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class EvaluationCriteriaExport implements FromCollection, WithHeadings, WithMapping
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return EvaluationCriteria::all();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Code',
            'Question',
            'Status',
            'Created At',
        ];
    }

    public function map($criteria): array
    {
        return [
            $criteria->id,
            $criteria->code,
            $criteria->question,
            $criteria->is_active ? 'Active' : 'Inactive',
            $criteria->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
