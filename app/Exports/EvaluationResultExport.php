<?php

namespace App\Exports;

use App\Models\Educational\Evaluation\Evaluation;
use App\Models\Educational\Evaluation\EvaluationForm;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class EvaluationResultExport implements FromCollection, WithHeadings, WithMapping
{
    protected $formId;
    protected $criteria;

    public function __construct($formId)
    {
        $this->formId = $formId;
        $form = EvaluationForm::with('criteria')->findOrFail($formId);
        $this->criteria = $form->criteria;
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return Evaluation::where('form_id', $this->formId)
            ->with(['teacher.userInformation', 'academicYear', 'semester', 'scores.criteria', 'majorDegreeLevel.major', 'studyShift'])
            ->latest()
            ->get();
    }

    public function headings(): array
    {
        $headers = [
            'ID',
            'Teacher Name',
            'Teacher Code',
            'Academic Year',
            'Semester',
            'Major',
            'Year Level',
            'Shift'
        ];

        foreach ($this->criteria as $criterion) {
            $headers[] = $criterion->code . ': ' . $criterion->question;
        }

        $headers[] = 'Good Points';
        $headers[] = 'Improvements';
        $headers[] = 'Submitted At';

        return $headers;
    }

    public function map($evaluation): array
    {
        $row = [
            $evaluation->id,
            $evaluation->teacher->userInformation->full_name ?? 'N/A',
            $evaluation->teacher->code ?? 'N/A',
            $evaluation->academicYear->name ?? 'N/A',
            $evaluation->semester->name ?? 'N/A',
            $evaluation->majorDegreeLevel->major->name ?? 'N/A',
            $evaluation->year_level,
            $evaluation->studyShift->name ?? 'N/A',
        ];

        // Map scores for each criterion
        $scores = $evaluation->scores->pluck('score', 'criteria_id')->toArray();
        foreach ($this->criteria as $criterion) {
            $row[] = $scores[$criterion->id] ?? '-';
        }

        $row[] = $evaluation->good_points;
        $row[] = $evaluation->improvements;
        $row[] = $evaluation->created_at->format('Y-m-d H:i');

        return $row;
    }
}
