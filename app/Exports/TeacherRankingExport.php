<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TeacherRankingExport implements FromView, WithColumnWidths, WithEvents, WithStyles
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
        // កំណត់ Font ខ្មែរទូទៅសម្រាប់សន្លឹកកិច្ចការទាំងមូលរហូតដល់ Column O
        $sheet->getStyle('A1:O1000')->getFont()->setName('Khmer OS Siemreap');

        // Merge cells ឱ្យដល់ជួរឈរ O (១៥ ជួរឈរ) ដើម្បីការពារកុំឱ្យមាន Error Content
        $sheet->mergeCells('A1:O1');
        $sheet->mergeCells('A2:O2');

        $sheet->mergeCells('A3:O3');
        $sheet->mergeCells('A4:O4');
        $sheet->mergeCells('A5:O5');
        $sheet->mergeCells('A6:O6');

        // តម្រឹមចំណងជើងធំឱ្យនៅកណ្តាល

        $sheet->getStyle('A1:O2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1:O2')->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

        $sheet->getStyle('A5:O6')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A5:O6')->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

        // តម្រឹមក្បាលតារាង (Row 7 និង Row 8)
        $sheet->getStyle('A7:O8')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A7:O8')->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

        // បង្វិលអក្សរក្បាលតារាងជួរក្រោម 90 ដឺក្រេ (ចាប់ពី Column G ដល់ O)
        $sheet->getStyle('G8:O8')->getAlignment()->setTextRotation(90);

        $sheet->getStyle('N7:O7')->getAlignment()->setTextRotation(90);
        $sheet->getStyle('D7:F7')->getAlignment()->setTextRotation(90);
        $sheet->getStyle('N8:O8')->getAlignment()->setTextRotation(90);
        $sheet->getStyle('D8:F8')->getAlignment()->setTextRotation(90);

        return [
            1 => ['font' => ['name' => 'Khmer OS Muol Light', 'size' => 12]],
            2 => ['font' => ['name' => 'Khmer OS Muol Light', 'size' => 12]],
            3 => ['font' => ['name' => 'Khmer OS Muol Light', 'size' => 12]],
            4 => ['font' => ['name' => 'Khmer OS Muol Light', 'size' => 12]],
            5 => ['font' => ['name' => 'Khmer OS Muol Light', 'size' => 12]],
            6 => ['font' => ['name' => 'Khmer OS Muol Light', 'size' => 12]],

            7 => ['font' => ['name' => 'Khmer OS Muol', 'size' => 11]],
            8 => ['font' => ['name' => 'Khmer OS Muol', 'size' => 11]],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                // ---------------------------------------------------------
                // ✨ នេះជាកូដដែលបន្ថែម៖ ប្ដូរពណ៌ Tab សន្លឹកកិច្ចការទៅជាពណ៌ផ្កាឈូក (Pink)
                // ---------------------------------------------------------

                $event->sheet->getTabColor()->setRGB('FFC0CB');

                $totalData = count($this->data);
                // ក្បាលតារាងចប់ត្រឹមជួរទី ៨ ដូច្នេះទិន្នន័យបញ្ចប់នៅជួរទី (៨ + ចំនួនគ្រូ)
                $highestRow = 8 + $totalData;
                $highestColumn = 'O';

                // ១. កំណត់ AutoFilter ដើម្បីឱ្យវាមានមុខងារដូច Table (Sort/Filter)
                $event->sheet->setAutoFilter('A8:O'.$highestRow);

                // គូសបន្ទាត់តារាងចាប់ពីក្បាលតារាង (Row 7) រហូតដល់ជួរចុងក្រោយ
                $range = 'A7:'.$highestColumn.$highestRow;
                $event->sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(
                    \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN
                );

                // ---------------------------------------------------------
                // គណនា Auto Height សម្រាប់អក្សរបង្វិលនៅ Row 8
                // ---------------------------------------------------------
                $maxCharacterLength = 0;
                $rotatedColumns = ['G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O'];

                foreach ($rotatedColumns as $col) {
                    $cellValue = $event->sheet->getCell($col.'8')->getValue();
                    if ($cellValue) {
                        $length = mb_strlen($cellValue, 'UTF-8');
                        if ($length > $maxCharacterLength) {
                            $maxCharacterLength = $length;
                        }
                    }
                }

                // កំណត់កម្ពស់ Row 1 ដល់ 6 (ផ្នែកចំណងជើង)
                for ($row = 1; $row <= 6; $row++) {
                    $event->sheet->getRowDimension($row)->setRowHeight(25);
                }

                // កំណត់កម្ពស់ Row 7 (ក្បាលតារាងជួរលើ)
                $event->sheet->getRowDimension(7)->setRowHeight(30);

                // កំណត់កម្ពស់ Row 8 (ក្បាលតារាងជួរក្រោមដែលមានអក្សរបង្វិល)
                $calculatedHeight = max(65, ($maxCharacterLength * 4.5) + 15);
                $event->sheet->getRowDimension(8)->setRowHeight($calculatedHeight);

                // តម្រឹមទិន្នន័យក្នុងតារាងឱ្យនៅចំកណ្តាលតាម Column នីមួយៗ (ចាប់ពី Row 9 ទៅ)
                $event->sheet->getStyle('A9:A'.$highestRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $event->sheet->getStyle('D9:F'.$highestRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $event->sheet->getStyle('G9:O'.$highestRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                // ---------------------------------------------------------
                // ✨ នេះជាកូដដែលបន្ថែម៖ កំណត់ Format Column M ឱ្យចេញ 0.00
                // ---------------------------------------------------------
                $event->sheet->getStyle('M9:M'.$highestRow)->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_NUMBER_00);

            },
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 25,
            'C' => 35,
            'D' => 8,
            'E' => 8,
            'F' => 12,
            'G' => 8,
            'H' => 8,
            'I' => 8,
            'J' => 8,
            'K' => 10,
            'L' => 10,
            'M' => 12,
            'N' => 10,
            'O' => 10,
        ];
    }
}
