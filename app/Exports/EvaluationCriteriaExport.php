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

        public function view(): View
    {
        return view('Educational.exports.Criteria', [
            'students' => $this->students,
        ]);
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

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:Z1000')->getFont()->setName('Khmer OS Battambang');

        $sheet->getStyle('A1:Z1000')->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

        return [
            1 => ['font' => ['bold' => true, 'size' => 12, 'name' => 'Khmer OS Muol Light']],
            2 => ['font' => ['bold' => true, 'size' => 12]],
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
