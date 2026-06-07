<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TeacherAnalysisExport implements FromView, ShouldAutoSize, WithStyles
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
        // 1. កំណត់ Font ខ្មែរស្ដង់ដារ និងទម្រង់កម្ពស់ជួរដេកជាទូទៅ
        $sheet->getStyle('A1:AZ1000')->getFont()->setName('Khmer OS Battambang')->setSize(11);
        $sheet->getStyle('A1:AZ1000')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->getStyle('A1:AZ1')->getFont()->setName('Khmer OS Muol Light')->setSize(12)->setBold(true);
        $sheet->getStyle('A2:AZ2')->getFont()->setName('Khmer OS Muol Light')->setSize(11);

        // 3. ស្វែងរកជួរដែលជា Table Headers និងផ្នែកស្ថិតិដើម្បីដំឡើង Style ទំនើប
        $highestRow = $sheet->getHighestRow();

        for ($row = 3; $row <= $highestRow; $row++) {
            $firstCellVal = $sheet->getCell("A{$row}")->getValue();

            // បើជាជួរចំណងជើង "ការវាយតម្លៃពីនិស្សិត..."
            if (str_contains((string) $firstCellVal, 'ការវាយតម្លៃពី')) {
                $sheet->getRowDimension($row)->setRowHeight(26);
                $sheet->getStyle("A{$row}:AZ{$row}")->getFont()->setName('Khmer OS Muol Light')->setSize(11);
            }
            // បើជាជួរក្បាលតារាង ល.រ, សំណួរ, ពិន្ទុ
            if ($firstCellVal === 'ល.រ') {
                $sheet->getRowDimension($row)->setRowHeight(25);
                $sheet->getStyle("A{$row}:AZ{$row}")->applyFromArray([

                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
            }

        }

        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                $event->sheet->getTabColor()->setRGB('FFC0CB');

                // Get dynamic highest row and column from the sheet
                $highestRow = $event->sheet->getHighestRow();
                $highestColumn = $event->sheet->getHighestColumn();

                // Apply borders from row 4 (where headers start) to the end
                $range = 'A4:'.$highestColumn.$highestRow;
                $event->sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(
                    \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN
                );

            }];

    }
}
