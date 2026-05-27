<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TeacherRankingExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function collection()
    {
        return collect($this->data);
    }

    public function headings(): array
    {
        return [
            'ល.រ (No)',
            'ឈ្មោះគ្រូបង្រៀន (Teacher Name)',
            'មុខវិជ្ជា (Subject)',
            'ជំនាន់ទី (Generation)',
            'ឆ្នាំទី (Year Level)',
            'ពេលសិក្សា (Study Shift)',
            'ចំនួននិសិ្សតវាយតម្លៃ (Evaluated Students)',
            'ចំនួននិសិ្សតសរុប (Total Students)',
            'ពិន្ទុនិស្សិត (Student Score)',
            'ពិន្ទុថ្នាក់ដឹកនាំ (Management Score)',
            'មធ្យមរួម (Average)',
            'និទ្ទេស (Grade)',
            'ចំណាត់ថ្នាក់ (Rank)',
        ];
    }

    public function map($row): array
    {
        // $row might be an array or object
        $row = (array) $row;
        return [
            $row['rank'] ?? '-',
            $row['name'] ?? '-',
            $row['subject'] ?? 'N/A',
            $row['generation'] ?? 'N/A',
            $row['year_level'] ?? 'N/A',
            $row['study_shift'] ?? 'N/A',
            $row['student_response_count'] ?? 0,
            $row['student_limit'] ?? 0,
            number_format($row['student_avg'] ?? 0, 2),
            number_format($row['management_avg'] ?? 0, 2),
            number_format($row['avg_score'] ?? 0, 2),
            $row['grade'] ?? '-',
            $row['rank'] ?? '-',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
