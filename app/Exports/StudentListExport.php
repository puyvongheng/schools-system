<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class StudentListExport implements FromArray, ShouldAutoSize, WithStyles, WithEvents
{
    protected $students;

    public function __construct($students)
    {
        $this->students = collect($students);
    }

    public function array(): array
    {
        $rows = [];

        // Row 1: Title
        $rows[] = ['បញ្ជីរាយនាមនិស្សិត', '', '', '', '', '', ''];

        // Row 2: Headers
        $rows[] = ['ល.រ', 'អត្តលេខ', 'គោត្តនាម និង នាម', 'ឈ្មោះឡាតាំង', 'ភេទ', 'លេខទូរស័ព្ទ', 'អ៊ីមែល'];

        // Data rows
        foreach ($this->students as $index => $student) {
            $gender = $student['gender'] ?? '-';
            if ($gender === 'male') $gender = 'ប្រុស';
            elseif ($gender === 'female') $gender = 'ស្រី';

            $rows[] = [
                $index + 1,
                $student['code'],
                $student['full_name'],
                $student['latin_name'] ?? '-',
                $gender,
                $student['phone'] ?? '-',
                $student['email'] ?? '-',
            ];
        }

        // Summary row
        $total  = $this->students->count();
        $female = $this->students->filter(fn($s) => ($s['gender'] ?? '') === 'female')->count();
        $rows[] = ['ចំនួនសិស្សសរុប', $total . ' នាក់', 'ស្រី', $female . ' នាក់', '', '', ''];

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet   = $event->sheet->getDelegate();
                $lastCol = 'G';
                $dataStart = 3;
                $studentCount = $this->students->count();
                $dataEnd   = $dataStart + $studentCount - 1;
                $summaryRow = $dataEnd + 1;

                // Merge title row
                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->getRowDimension(1)->setRowHeight(30);

                // Title style
                $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
                    'font'      => ['bold' => true, 'size' => 14, 'name' => 'Khmer OS Muol Light', 'color' => ['argb' => 'FF1F3864']],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFD9E1F2']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                // Header row style
                $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
                    'font'      => ['bold' => true, 'size' => 11, 'name' => 'Khmer OS Battambang', 'color' => ['argb' => 'FFFFFFFF']],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF4472C4']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF1F3864']]],
                ]);
                $sheet->getRowDimension(2)->setRowHeight(22);

                // Data rows alternating colors
                for ($i = $dataStart; $i <= $dataEnd; $i++) {
                    $bg = ($i % 2 === 0) ? 'FFF2F7FF' : 'FFFFFFFF';
                    $sheet->getStyle("A{$i}:{$lastCol}{$i}")->applyFromArray([
                        'font'      => ['size' => 10, 'name' => 'Khmer OS Battambang'],
                        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bg]],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFBFBFBF']]],
                    ]);
                    // Name columns left-aligned
                    $sheet->getStyle("C{$i}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    $sheet->getStyle("D{$i}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                }

                // Summary row
                $sheet->getStyle("A{$summaryRow}:{$lastCol}{$summaryRow}")->applyFromArray([
                    'font'      => ['bold' => true, 'size' => 11, 'name' => 'Khmer OS Battambang'],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFFD966']],
                    'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF000000']]],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                // Apply global Khmer font
                $sheet->getStyle("A1:{$lastCol}{$summaryRow}")
                    ->getFont()->setName('Khmer OS Battambang');
            },
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [];
    }
}
