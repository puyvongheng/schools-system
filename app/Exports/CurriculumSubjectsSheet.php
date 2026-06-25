<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CurriculumSubjectsSheet implements FromArray, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    protected Collection $curriculums;

    public function __construct(Collection $curriculums)
    {
        $this->curriculums = $curriculums;
    }

    public function title(): string
    {
        return 'Subjects & Teachers';
    }

    public function headings(): array
    {
        return [
            'Curriculum ID',
            'Class Name',
            'Academic Year',
            'Major',
            'Subject Code',      // used on import
            'Subject Name',
            'Credit',
            'Teacher Code',      // used on import
            'Teacher Name',
            'Hours',
            'Sessions',
        ];
    }

    public function array(): array
    {
        $rows = [];

        foreach ($this->curriculums as $cur) {
            $subjects = $cur->subjects ?? collect();

            if ($subjects->isEmpty()) {
                // Still export a row for the curriculum even with no subjects
                $rows[] = [
                    $cur->id,
                    $cur->name,
                    $cur->academicYear?->name,
                    $cur->majorDegreeLevel?->major?->name,
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                ];
                continue;
            }

            foreach ($subjects as $subject) {
                $pivot   = $subject->pivot;
                $teacher = $pivot?->teacher ?? null;

                // Try to resolve teacher via pivot teacher_id
                if (! $teacher && $pivot?->teacher_id) {
                    $teacher = \App\Models\Educational\Teacher\Teacher::with('userInformation')
                        ->find($pivot->teacher_id);
                }

                $teacherCode = $teacher?->code ?? '';
                $teacherName = '';
                if ($teacher?->userInformation) {
                    $teacherName = trim(
                        ($teacher->userInformation->first_name ?? '') . ' ' .
                        ($teacher->userInformation->last_name ?? '')
                    );
                }

                $rows[] = [
                    $cur->id,
                    $cur->name,
                    $cur->academicYear?->name,
                    $cur->majorDegreeLevel?->major?->name,
                    $subject->code ?? '',       // Subject code
                    $subject->name,
                    $subject->credit ?? '',
                    $teacherCode,               // Teacher code
                    $teacherName,
                    $pivot?->hours ?? '',
                    $pivot?->sessions ?? '',
                ];
            }
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '70AD47']],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 14,
            'B' => 28,
            'C' => 16,
            'D' => 28,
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
