<?php

namespace App\Exports;

use App\Models\Educational\Curriculum\Curriculum;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class CurriculumsExport implements WithMultipleSheets
{
    use Exportable;

    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function sheets(): array
    {
        $curriculums = $this->loadCurriculums();

        return [
            new CurriculumsMainSheet($curriculums),
            new CurriculumSubjectsSheet($curriculums),
        ];
    }

    protected function loadCurriculums(): Collection
    {
        if (! empty($this->filters['template'])) {
            return collect();
        }

        $query = Curriculum::with([
            'majorDegreeLevel.major',
            'majorDegreeLevel.degreeLevel',
            'academicYear',
            'studyShift',
            'semester',
            'generation',
            'subjects.teachers', // pivot has teacher_id
        ]);

        if (! empty($this->filters['academic_year_id'])) {
            $query->where('academic_year_id', $this->filters['academic_year_id']);
        }
        if (! empty($this->filters['major_degree_level_id'])) {
            $query->where('major_degree_level_id', $this->filters['major_degree_level_id']);
        }
        if (! empty($this->filters['semester_id'])) {
            $query->where('semester_id', $this->filters['semester_id']);
        }
        if (! empty($this->filters['shift_id'])) {
            $query->where('shift_id', $this->filters['shift_id']);
        }
        if (! empty($this->filters['year_level'])) {
            $query->where('year_level', $this->filters['year_level']);
        }

        return $query->latest()->get();
    }
}
