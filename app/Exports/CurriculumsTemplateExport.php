<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Blank two-sheet template for the Curriculum & Subjects import wizard.
 *
 * Sheet 1 — "Curriculums"   : class-level data (one row per class block)
 * Sheet 2 — "Subjects"      : subject/teacher rows linked by Class Name
 */
class CurriculumsTemplateExport implements WithMultipleSheets
{
    use Exportable;

    public function sheets(): array
    {
        return [
            new CurriculumsTemplateMainSheet(),
            new CurriculumsTemplateSubjectsSheet(),
        ];
    }
}
