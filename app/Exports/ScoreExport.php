<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ScoreExport implements FromView, ShouldAutoSize, WithEvents, WithStyles
{
    protected $students;

    protected $major;

    protected $subject;

    protected $semester;

    protected $academicYear;

    protected $generation;

    protected $shift;

    protected $yearLevel;

    protected $scoreTypes;

    protected $date;

    public function __construct($students, $major, $subject, $semester, $academicYear, $generation, $shift, $yearLevel, $scoreTypes, $date)
    {
        $this->students = $students;
        $this->major = $major;
        $this->subject = $subject;
        $this->semester = $semester;
        $this->academicYear = $academicYear;
        $this->generation = $generation;
        $this->shift = $shift;
        $this->yearLevel = $yearLevel;
        $this->scoreTypes = $scoreTypes;
        $this->date = $date;
    }

    public function view(): View
    {
        return view('Educational.exports.scores', [
            'students' => $this->students,
            'major' => $this->major,
            'subject' => $this->subject,
            'semester' => $this->semester,
            'academicYear' => $this->academicYear,
            'generation' => $this->generation,
            'shift' => $this->shift,
            'yearLevel' => $this->yearLevel,
            'scoreTypes' => $this->scoreTypes,
            'date' => $this->date,
        ]);
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:Z1000')->getFont()->setName('Khmer OS Siemreap');
        // Merge cells for header rows
        $totalCols = 8 + count($this->scoreTypes);
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($totalCols);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->mergeCells("A3:{$lastCol}3");
        $sheet->mergeCells("A4:{$lastCol}4");
        $sheet->mergeCells("A5:{$lastCol}5");
        $sheet->getStyle("A1:{$lastCol}5")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A1:{$lastCol}5")->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

        $sheet->getStyle("A6:{$lastCol}7")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A6:{$lastCol}7")->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

        return [
            1 => ['font' => ['name' => 'Khmer OS Muol Light', 'size' => 12]],
            2 => ['font' => ['name' => 'Khmer OS Muol Light', 'size' => 11]],
            3 => ['font' => ['name' => 'Khmer OS Muol Light', 'size' => 11]],
            4 => ['font' => ['name' => 'Khmer OS Muol Light', 'size' => 11]],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $totalData = count($this->students);
                $highestRow = 7 + $totalData;
                $totalCols = 8 + count($this->scoreTypes);
                $highestColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($totalCols);

                // Add border
                $range = 'A6:'.$highestColumn.$highestRow;
                $event->sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(
                    \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN
                );

                // Heights
                for ($row = 1; $row <= 5; $row++) {
                    $event->sheet->getRowDimension($row)->setRowHeight(25);
                }
                $event->sheet->getRowDimension(6)->setRowHeight(30);
                $event->sheet->getRowDimension(7)->setRowHeight(30);
            },
        ];
    }
}
