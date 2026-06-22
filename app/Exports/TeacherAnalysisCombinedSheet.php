<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithTitle;

class TeacherAnalysisCombinedSheet extends TeacherAnalysisExport implements WithTitle
{
    protected $sheetName;

    public function __construct($data, $academicYear = '', $semester = '', $sheetName = '')
    {
        parent::__construct($data, $academicYear, $semester);
        $this->sheetName = $sheetName;
    }

    public function title(): string
    {
        return $this->sheetName;
    }
}
