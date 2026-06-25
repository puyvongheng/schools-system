<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TeacherPerformanceExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function collection()
    {
        return $this->data;
    }

    public function headings(): array
    {
        return [
            'ID',
            'Code',
            'Teacher Name',
            'Gender',
            'Total Responses',
            'Total Points',
            'Average Score',
            'Grade',
        ];
    }

    public function map($row): array
    {
        return [
            $row['id'],
            $row['code'],
            $row['name'],
            $row['gender'],
            $row['response_count'],
            $row['total_score'],
            number_format($row['avg_score'], 2),
            $row['grade'],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
