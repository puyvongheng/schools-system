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
            'Created At'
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
            $form->created_at->format('Y-m-d H:i')
        ];
    }
}
