<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TeacherRankingExport implements FromView, WithStyles, WithColumnWidths
{
    protected $data;
    protected $academicYear;
    protected $semester;
    protected $faculty;

    public function __construct($data, $academicYear = '', $semester = '', $faculty = '')
    {
        $this->data = $data;
        $this->academicYear = $academicYear;
        $this->semester = $semester;
        $this->faculty = $faculty;
    }

    public function view(): View
    {
        return view('Educational.exports.teacher_ranking', [
            'teachers' => $this->data,
            'academicYear' => $this->academicYear,
            'semester' => $this->semester,
            'faculty' => $this->faculty,
        ]);
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:M1000')->getFont()->setName('Khmer OS Battambang');
        
        // Merge cells for the header
        $sheet->mergeCells('A1:M1');
        $sheet->mergeCells('A2:M2'); // You can split this if you want it left-aligned only for some columns, but HTML will handle it
        $sheet->mergeCells('A3:M3');
        $sheet->mergeCells('A4:M4');
        $sheet->mergeCells('A5:M5');

        // Center general headers
        $sheet->getStyle('A1:M1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        
        // Table headers alignment and rotation
        $sheet->getStyle('A6:M7')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A6:M7')->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        
        // Text rotation for specific headers (D to H, L, M)
        $sheet->getStyle('D6:H7')->getAlignment()->setTextRotation(90);
        $sheet->getStyle('L6:M7')->getAlignment()->setTextRotation(90);
        // I7, J7, K7 also rotated 90
        $sheet->getStyle('I7:K7')->getAlignment()->setTextRotation(90);

        // Add borders to the table (row 6 onwards)
        $highestRow = $sheet->getHighestRow();
        if ($highestRow >= 6) {
            $sheet->getStyle('A6:M' . $highestRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        return [
            1 => ['font' => ['bold' => true, 'name' => 'Khmer OS Muol Light']],
            2 => ['font' => ['bold' => true, 'name' => 'Khmer OS Muol Light']],
            3 => ['font' => ['bold' => true, 'name' => 'Khmer OS Muol Light']],
            4 => ['font' => ['bold' => true, 'name' => 'Khmer OS Muol Light']],
            5 => ['font' => ['bold' => true, 'name' => 'Khmer OS Muol Light']],
            6 => ['font' => ['bold' => true]],
            7 => ['font' => ['bold' => true]],
        ];
    }
    
    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 25,
            'C' => 35,
            'D' => 6,
            'E' => 6,
            'F' => 12,
            'G' => 8,
            'H' => 8,
            'I' => 8,
            'J' => 8,
            'K' => 8,
            'L' => 8,
            'M' => 8,
        ];
    }
}
