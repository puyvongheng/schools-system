<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CurriculumsMainSheet implements FromArray, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    protected Collection $curriculums;

    public function __construct(Collection $curriculums)
    {
        $this->curriculums = $curriculums;
    }

    public function title(): string
    {
        return 'Curriculums';
    }

    public function headings(): array
    {
        return [
            'ID',
            'Class Name',
            'Academic Year',
            'Major',
            'Degree Level',
            'Year Level',
            'Semester',
            'Study Shift',
            'Generation',
            'Max Students',
            'Active',
        ];
    }

    public function array(): array
    {
        return $this->curriculums->map(function ($cur) {
            return [
                $cur->id,
                $cur->name,
                $cur->academicYear?->name,
                $cur->majorDegreeLevel?->major?->name,
                $cur->majorDegreeLevel?->degreeLevel?->name,
                $cur->year_level,
                $cur->semester?->name,
                $cur->studyShift?->name,
                $cur->generation?->name ?? $cur->generation_id,
                $cur->max_students,
                $cur->is_active ? 'Yes' : 'No',
            ];
        })->toArray();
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
            'A' => 8,
            'B' => 30,
            'C' => 18,
            'D' => 30,
            'E' => 20,
            'F' => 12,
            'G' => 12,
            'H' => 18,
            'I' => 14,
            'J' => 14,
            'K' => 10,
        ];
    }
}
