<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class StudentScoreExport implements FromArray, ShouldAutoSize, WithStyles, WithEvents
{
    protected $students;
    protected $scoreTypes;
    protected $subjectName;

    // track layout for formula writing
    protected int $dataStartRow = 3; // row 1=title, row 2=headers

    public function __construct($students, $scoreTypes, $subjectName = '')
    {
        $this->students    = collect($students);
        $this->scoreTypes  = collect($scoreTypes);
        $this->subjectName = $subjectName;
    }

    public function array(): array
    {
        $rows = [];

        // Row 1: Title (merged externally via AfterSheet)
        $titleColCount = $this->scoreTypes->count() + 4; // No + Code + Name + scores + Total
        $titleRow = ['តារាងពិន្ទុសិស្ស — ' . $this->subjectName];
        for ($i = 1; $i < $titleColCount; $i++) {
            $titleRow[] = '';
        }
        $rows[] = $titleRow;

        // Row 2: Headers
        $headers = ['ល.រ', 'អត្តលេខ', 'ឈ្មោះសិស្ស'];
        foreach ($this->scoreTypes as $type) {
            $headers[] = $type->name . ' (' . $type->max_score . ')';
        }
        $headers[] = 'សរុប';
        $rows[] = $headers;

        // Rows 3+: Student data (no total — formula added via AfterSheet)
        foreach ($this->students as $index => $student) {
            $row = [
                $index + 1,
                $student['code'],
                $student['full_name'],
            ];
            foreach ($this->scoreTypes as $type) {
                $row[] = $student['scores'][$type->id] ?? '';
            }
            $row[] = ''; // placeholder for SUM formula
            $rows[] = $row;
        }

        // Summary row
        $summaryRow = ['', '', 'ចំនួនសិស្សសរុប'];
        foreach ($this->scoreTypes as $type) {
            $summaryRow[] = $this->students->filter(fn($s) => isset($s['scores'][$type->id]) && $s['scores'][$type->id] !== '')->count() . ' នាក់';
        }
        $summaryRow[] = '';
        $rows[] = $summaryRow;

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet        = $event->sheet->getDelegate();
                $typeCount    = $this->scoreTypes->count();
                $totalCols    = $typeCount + 4; // No + Code + Name + scores + Total
                $lastColLetter = Coordinate::stringFromColumnIndex($totalCols);
                $totalColLetter = $lastColLetter; // Total is last col
                $firstScoreColLetter = Coordinate::stringFromColumnIndex(4); // D

                $studentCount = $this->students->count();
                $dataEnd      = $this->dataStartRow + $studentCount - 1;
                $summaryRow   = $dataEnd + 1;

                // 1. Merge title row
                $sheet->mergeCells("A1:{$lastColLetter}1");
                $sheet->getStyle('A1')->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(1)->setRowHeight(30);

                // 2. Add SUM formulas for each student row
                for ($i = $this->dataStartRow; $i <= $dataEnd; $i++) {
                    $lastScoreColLetter = Coordinate::stringFromColumnIndex(3 + $typeCount);
                    $sheet->setCellValue(
                        "{$totalColLetter}{$i}",
                        "=SUM({$firstScoreColLetter}{$i}:{$lastScoreColLetter}{$i})"
                    );
                }

                // 3. Style: Title row
                $sheet->getStyle("A1:{$lastColLetter}1")->applyFromArray([
                    'font'      => ['bold' => true, 'size' => 14, 'name' => 'Khmer OS Muol Light', 'color' => ['argb' => 'FF1F3864']],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFD9E1F2']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                // 4. Style: Header row
                $sheet->getStyle("A2:{$lastColLetter}2")->applyFromArray([
                    'font'      => ['bold' => true, 'size' => 11, 'name' => 'Khmer OS Battambang', 'color' => ['argb' => 'FFFFFFFF']],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF4472C4']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF1F3864']]],
                ]);
                $sheet->getRowDimension(2)->setRowHeight(22);

                // 5. Style: Data rows with alternating colors
                for ($i = $this->dataStartRow; $i <= $dataEnd; $i++) {
                    $bg = ($i % 2 === 0) ? 'FFF2F7FF' : 'FFFFFFFF';
                    $sheet->getStyle("A{$i}:{$lastColLetter}{$i}")->applyFromArray([
                        'font'      => ['size' => 10, 'name' => 'Khmer OS Battambang'],
                        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bg]],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFBFBFBF']]],
                    ]);
                    // Name column left-aligned
                    $sheet->getStyle("C{$i}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    // Total column: green background, bold
                    $sheet->getStyle("{$totalColLetter}{$i}")->applyFromArray([
                        'font'  => ['bold' => true, 'color' => ['argb' => 'FF375623']],
                        'fill'  => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE2F0D9']],
                    ]);
                }

                // 6. Style: Summary row
                $sheet->getStyle("A{$summaryRow}:{$lastColLetter}{$summaryRow}")->applyFromArray([
                    'font'  => ['bold' => true, 'size' => 11, 'name' => 'Khmer OS Battambang'],
                    'fill'  => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFFD966']],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF000000']]],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                // 7. Set overall Khmer font for all cells
                $sheet->getStyle("A1:{$lastColLetter}{$summaryRow}")
                    ->getFont()->setName('Khmer OS Battambang');
            },
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [];
    }
}
