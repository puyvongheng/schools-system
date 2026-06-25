<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StudentsExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles
{
    protected $students;

    public function __construct($students)
    {
        $this->students = $students;
    }

    public function array(): array
    {
        $data = [];
        foreach ($this->students as $student) {
            $userInfo = $student->userInformation;

            // Major name
            $majorName = $student->latestEnrollment?->curriculum?->majorDegreeLevel?->major?->name ?? '';

            // Degree Level
            $degreeLevel = $student->latestEnrollment?->curriculum?->majorDegreeLevel?->degreeLevel?->name ?? '';

            // Admitted Academic Year name (ឆ្នាំចូលរៀន)
            $academicYearName = $student->academicYear?->name ?? '';

            // Study Academic Year name (ឆ្នាំសិក្សា)
            $studyAcademicYearName = $student->latestEnrollment?->curriculum?->academicYear?->name ?? '';

            // Semester
            $semester = $student->latestEnrollment?->curriculum?->semester?->name ?? '';

            // Generation
            $generation = $student->latestEnrollment?->curriculum?->generation?->generations ?? '';

            // Shift
            $shift = $student->latestEnrollment?->curriculum?->studyShift?->name ?? '';

            // Year Level
            $yearLevel = $student->latestEnrollment?->curriculum?->year_level ?? '';

            $data[] = [
                $student->code,
                $userInfo?->first_name ?? '',
                $userInfo?->last_name ?? '',
                $userInfo?->latin_first_name ?? '',
                $userInfo?->latin_last_name ?? '',
                $userInfo?->gender instanceof \BackedEnum ? $userInfo->gender->value : ($userInfo?->gender ?? 'male'),
                $userInfo?->dob ? \Carbon\Carbon::parse($userInfo->dob)->format('Y-m-d') : '',
                $userInfo?->phone ?? '',
                $userInfo?->user?->email ?? ($userInfo?->email ?? ''),
                $majorName,
                $degreeLevel,
                $academicYearName,
                $studyAcademicYearName,
                $semester,
                $generation,
                $shift,
                $yearLevel,
            ];
        }

        return $data;
    }

    public function headings(): array
    {
        return [
            'Code (optional) - អត្តលេខសិស្ស',
            'First Name (Khmer) - នាមខ្លួន (ខ្មែរ)',
            'Last Name (Khmer) - គោត្តនាម (ខ្មែរ)',
            'First Name (Latin) - First Name (Latin)',
            'Last Name (Latin) - Last Name (Latin)',
            'Gender (male/female) - ភេទ',
            'Date of Birth (YYYY-MM-DD) - ថ្ងៃខែឆ្នាំកំណើត',
            'Phone - លេខទូរស័ព្ទ',
            'Email - អ៊ីម៉ែល',
            'Major Name - ជំនាញ',
            'Degree Level - កម្រិតសញ្ញាបត្រ',
            'Academic Year (name) - ឆ្នាំចូលរៀន',
            'Study Academic Year - ឆ្នាំសិក្សា',
            'Semester - ឆមាស',
            'Generation - ជំនាន់',
            'Shift - វេនសិក្សា',
            'Year Level (1-5) - ឆ្នាំ',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('A1:Z1000')->getFont()->setName('Khmer OS Battambang');
        $sheet->getStyle('A1:Z1000')->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11, 'name' => 'Khmer OS Muol Light'],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '4472C4']],
            ],
        ];
    }
}
