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
 * Sheet 2: Subjects & Teachers (blank template for import)
 *
 * Heading slugs used by the importer:
 *   'Curriculum ID' → curriculum_id  (DB id if re-importing; blank for new)
 *   'Class Name'    → class_name     (must match Sheet 1 Class Name)
 *   'Academic Year' → academic_year  (optional; used as fallback)
 *   'Major'         → major          (optional; used as fallback)
 *   'Subject Code'  → subject_code
 *   'Subject Name'  → subject_name
 *   'Credit'        → credit
 *   'Teacher Code'  → teacher_code
 *   'Teacher Name'  → teacher_name   (optional; informational only)
 *   'Hours'         → hours
 *   'Sessions'      → sessions
 */
class CurriculumsTemplateSubjectsSheet implements FromArray, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    public function title(): string
    {
        return 'Subjects & Teachers';
    }

    public function headings(): array
    {
        // ⚠️ Keep these identical to CurriculumSubjectsSheet so exported
        // data files are directly re-importable.
        return [
            'Curriculum ID',  // blank for new; DB id for update
            'Class Name',     // must match Sheet 1 Class Name exactly
            'Academic Year',
            'Major',
            'Subject Code',
            'Subject Name',
            'Credit',
            'Teacher Code',
            'Teacher Name',
            'Hours',
            'Sessions',
        ];
    }

    public function array(): array
    {
        // Two grey italic sample rows
        return [
            ['', 'CS-Year3-GroupA', '2025-2026', 'Computer Science', 'CS-301', 'Software Engineering',   3, 'TCH-001', 'John Doe',   45, 15],
            ['', 'CS-Year3-GroupA', '2025-2026', 'Computer Science', 'CS-302', 'Database Management',    3, 'TCH-002', 'Jane Smith', 45, 15],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            // Green header row
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '70AD47']],
            ],
            // Grey italic sample rows
            2 => ['font' => ['italic' => true, 'color' => ['rgb' => '999999']]],
            3 => ['font' => ['italic' => true, 'color' => ['rgb' => '999999']]],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 14,  // Curriculum ID
            'B' => 28,  // Class Name
            'C' => 16,  // Academic Year
            'D' => 28,  // Major
            'E' => 16,  // Subject Code
            'F' => 30,  // Subject Name
            'G' => 10,  // Credit
            'H' => 16,  // Teacher Code
            'I' => 28,  // Teacher Name
            'J' => 10,  // Hours
            'K' => 12,  // Sessions
        ];
    }
}
