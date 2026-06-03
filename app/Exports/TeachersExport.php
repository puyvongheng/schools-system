<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TeachersExport implements FromView, WithStyles, ShouldAutoSize
{
    protected $teachers;

    public function __construct($teachers)
    {
        $this->teachers = $teachers;
    }

    public function view(): View
    {
        return view('Educational.exports.teachers', [
            'teachers' => $this->teachers,
        ]);
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:Z1000')->getFont()->setName('Khmer OS Battambang');
        
        $sheet->getStyle('A1:Z1000')->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        
        return [
            1 => ['font' => ['bold' => true, 'size' => 14, 'name' => 'Khmer OS Muol Light']],
            2 => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }
}
