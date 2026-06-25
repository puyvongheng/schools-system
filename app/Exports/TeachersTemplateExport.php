<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TeachersTemplateExport implements FromArray, WithColumnWidths, WithHeadings, WithStyles
{
    public function array(): array
    {
        // Sample data rows to guide the importer
        return [
            ['TCH-001', 'សុក', 'សាន', 'Sok', 'San', 'male', '1985-10-25', '012345678', 'soksan@example.com', 'teacher', 'Computer Science', 'Teacher'],
        ];
    }

    public function headings(): array
    {
        return [
            'Code (optional)',
            'First Name (Khmer)',
            'Last Name (Khmer)',
            'First Name (Latin)',
            'Last Name (Latin)',
            'Gender (male/female)',
            'Date of Birth (YYYY-MM-DD)',
            'Phone',
            'Email',
            'Position (teacher/principal/head_of_department/vice_principal)',
            'Department Name',
            'Role (optional)',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '4472C4']],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 15,
            'B' => 20,
            'C' => 20,
            'D' => 20,
            'E' => 20,
            'F' => 18,
            'G' => 22,
            'H' => 15,
            'I' => 25,
            'J' => 45,
            'K' => 25,
            'L' => 25,
        ];
    }
}
