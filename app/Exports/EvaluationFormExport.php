<?php

namespace App\Exports;

use App\Models\Educational\Evaluation\EvaluationForm;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class EvaluationFormExport implements FromCollection, WithHeadings, WithMapping
{
    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return EvaluationForm::with(['academicYear', 'semester', 'evaluations', 'majorDegreeLevel.major', 'studyShift'])->latest()->get();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Title',
            'Academic Year',
            'Semester',
            'Major/Degree',
            'Year Level',
            'Study Shift',
            'Total Submissions',
            'Expires At',
            'Status',
            'Created At',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:M1000')->getFont()->setName('!Khmer OS Siemreap');

        // Merge cells for the header
        $sheet->mergeCells('A1:M1');

        // Add borders to the table (row 6 onwards)
        $highestRow = $sheet->getHighestRow();
        if ($highestRow >= 6) {
            $sheet->getStyle('A6:M'.$highestRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        return [
            1 => ['font' => ['name' => 'Khmer OS Muol Light']],
            2 => ['font' => ['name' => 'Khmer OS Muol Light']],

        ];
    }

    public function map($form): array
    {
        return [
            $form->id,
            $form->title,
            $form->academicYear->name ?? 'N/A',
            $form->semester->name ?? 'N/A',
            $form->majorDegreeLevel->major->name ?? 'All',
            $form->year_level ?? 'All',
            $form->studyShift->name ?? 'All',
            $form->evaluations->count(),
            $form->expires_at ? $form->expires_at->format('Y-m-d H:i') : 'Never',
            $form->is_active ? 'Active' : 'Inactive',
            $form->created_at->format('Y-m-d H:i'),
        ];
    }
}
