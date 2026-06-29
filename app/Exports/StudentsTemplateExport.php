<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StudentsTemplateExport implements FromArray, WithColumnWidths, WithHeadings, WithStyles
{
    public function array(): array
    {
        // Sample data rows to guide the importer
        return [
            ['STU-001', 'ដារ៉ា', 'គឹម', 'Dara', 'Kim', 'male', '2000-05-15', '012345678', 'dara@example.com', 'Computer Science', 'Bachelor', '2022-2023', '2025-2026', 'Semester 1', 'Batch 25', 'Morning', '1'],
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
            'Degree Level',
            'Academic Year (name)',
            'Study Academic Year',
            'Semester',
            'Generation',
            'Shift',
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
            'L' => 22,
            'M' => 22,
            'N' => 15,
            'O' => 15,
            'P' => 15,
            'Q' => 15,
        ];
    }
}
