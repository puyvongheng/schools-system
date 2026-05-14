<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Collection;

class StudentListExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $students;

    public function __construct($students)
    {
        $this->students = collect($students);
    }

    public function collection(): Collection
    {
        return $this->students;
    }

    public function headings(): array
    {
        return ['No.', 'Student Code', 'Full Name (Khmer)', 'Full Name (Latin)', 'Gender', 'Phone', 'Email'];
    }

    public function map($row): array
    {
        static $index = 0;
        $index++;

        return [
            $index,
            $row['code'],
            $row['full_name'],
            $row['latin_name'] ?? '-',
            $row['gender'] ?? '-',
            $row['phone'] ?? '-',
            $row['email'] ?? '-',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
