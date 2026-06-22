<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\WithTitle;

class TeacherRankingCombinedSheet extends TeacherRankingExport implements WithTitle
{
    public function view(): View
    {
        return view('Educational.exports.teacher_ranking', [
            'teachers' => $this->data,
            'academicYear' => $this->academicYear,
            'semester' => $this->semester,
            'faculty' => $this->faculty,
            'is_combined_export' => true,
        ]);
    }

    public function title(): string
    {
        return 'Ranking Summary';
    }
}
