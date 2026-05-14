<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Collection;

class StudentScoreExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithTitle
{
    protected $students;
    protected $scoreTypes;
    protected $subjectName;

    public function __construct($students, $scoreTypes, $subjectName = '')
    {
        $this->students = collect($students);
        $this->scoreTypes = collect($scoreTypes);
        $this->subjectName = $subjectName;
    }

    public function collection(): Collection
    {
        return $this->students;
    }

    public function title(): string
    {
        return 'Student Scores';
    }

    public function headings(): array
    {
        $headers = ['No.', 'Student Code', 'Full Name'];
        foreach ($this->scoreTypes as $type) {
            $headers[] = $type->name;
        }
        return $headers;
    }

    public function map($row): array
    {
        static $index = 0;
        $index++;

        $data = [
            $index,
            $row['code'],
            $row['full_name'],
        ];

        foreach ($this->scoreTypes as $type) {
            $data[] = $row['scores'][$type->id] ?? '-';
        }

        return $data;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
