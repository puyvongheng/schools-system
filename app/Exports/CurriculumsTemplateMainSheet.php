<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Sheet 1: Curriculums (blank template for import)
 *
 * ⚠️ Column headings MUST slugify to exactly the keys the importer reads:
 *   'Class Name'   → class_name   | 'Academic Year' → academic_year
 *   'Major'        → major        | 'Degree Level'  → degree_level
 *   'Year Level'   → year_level   | 'Semester'      → semester   (integer: 1, 2 …)
 *   'Study Shift'  → study_shift  | 'Generation'    → generation
 *   'Max Students' → max_students | 'Active'        → active
 */
class CurriculumsTemplateMainSheet implements FromArray, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    public function title(): string
    {
        return 'Curriculums';
    }

    public function headings(): array
    {
        // These names MUST match what CurriculumsMainSheet exports so that
        // an exported file can be re-imported without editing.
        return [
            'ID',             // leave blank → create new; fill with DB id → update
            'Class Name',
            'Academic Year',  // e.g. 2025-2026
            'Major',
            'Degree Level',   // e.g. Bachelor
            'Year Level',     // integer 1-6
            'Semester',       // integer number (1, 2, …)
            'Study Shift',    // e.g. Morning
            'Generation',     // e.g. 24
            'Max Students',
            'Active',         // Yes / No
        ];
    }

    public function array(): array
    {
        // One sample row to guide the user; styled italic/grey in styles()
        return [
            ['', 'CS-Year3-GroupA', '2025-2026', 'Computer Science', 'Bachelor', 3, 1, 'Morning', '24', 45, 'Yes'],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            // Blue header row
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            ],
            // Grey italic sample row
            2 => [
                'font' => ['italic' => true, 'color' => ['rgb' => '999999']],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 8,   // ID
            'B' => 28,  // Class Name
            'C' => 16,  // Academic Year
            'D' => 28,  // Major
            'E' => 18,  // Degree Level
            'F' => 12,  // Year Level
            'G' => 12,  // Semester
            'H' => 16,  // Study Shift
            'I' => 14,  // Generation
            'J' => 14,  // Max Students
            'K' => 10,  // Active
        ];
    }
}
