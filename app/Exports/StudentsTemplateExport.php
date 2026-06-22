<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StudentsTemplateExport implements FromArray, WithHeadings, WithStyles, WithColumnWidths
{
    public function array(): array
    {
        // Sample data rows to guide the importer
        return [
            ['STU-001', 'ដារ៉ា', 'គឹម', 'Dara', 'Kim', 'male', '2000-05-15', '012345678', 'dara@example.com', 'Computer Science', '2025-2026', '1'],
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
            'Major Name',
            'Academic Year (name)',
            'Year Level (1-5)',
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
            'J' => 25,
            'K' => 18,
            'L' => 15,
        ];
    }
}
