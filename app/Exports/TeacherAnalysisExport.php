<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TeacherAnalysisExport implements FromView, WithStyles, ShouldAutoSize
{
    protected $data;
    protected $academicYear;
    protected $semester;

    public function __construct($data, $academicYear = '', $semester = '')
    {
        $this->data = $data;
        $this->academicYear = $academicYear;
        $this->semester = $semester;
    }

    public function view(): View
    {
        return view('Educational.exports.teacher_analysis', [
            'data' => $this->data,
            'academicYear' => $this->academicYear,
            'semester' => $this->semester,
        ]);
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:AZ1000')->getFont()->setName('Khmer OS Battambang');
        
        $sheet->getStyle('A1:AZ1000')->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        
        return [
            1 => ['font' => ['bold' => true, 'size' => 14, 'name' => 'Khmer OS Muol Light']],
            2 => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }
}
