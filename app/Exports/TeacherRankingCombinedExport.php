<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class TeacherRankingCombinedExport implements WithMultipleSheets
{
    use Exportable;

    protected $rankedTeachers;

    protected $teachersData;

    protected $academicYear;

    protected $semester;

    protected $faculty;

    public function __construct($rankedTeachers, $teachersData, $academicYear = '', $semester = '', $faculty = '')
    {
        $this->rankedTeachers = $rankedTeachers;
        $this->teachersData = $teachersData;
        $this->academicYear = $academicYear;
        $this->semester = $semester;
        $this->faculty = $faculty;
    }

    public function sheets(): array
    {
        $sheets = [];

        // 1. Add Summary Sheet (Teacher Ranking)
        $sheets[] = new TeacherRankingCombinedSheet(
            $this->rankedTeachers,
            $this->academicYear,
            $this->semester,
            $this->faculty
        );

        // 2. Add Analysis Sheet for each teacher
        foreach ($this->teachersData as $data) {
            $sheets[] = new TeacherAnalysisCombinedSheet(
                $data,
                $this->academicYear,
                $this->semester,
                $data['sheetName']
            );
        }

        return $sheets;
    }
}
