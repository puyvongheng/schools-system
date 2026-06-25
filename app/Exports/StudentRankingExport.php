<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class StudentRankingExport implements WithMultipleSheets
{
    protected $topAttendance;

    protected $topScores;

    public function __construct($topAttendance, $topScores)
    {
        $this->topAttendance = $topAttendance;
        $this->topScores = $topScores;
    }

    public function sheets(): array
    {
        return [
            new StudentRankingAttendanceSheet($this->topAttendance),
            new StudentRankingScoreSheet($this->topScores),
        ];
    }
}

// ── Sheet 1: Top Attendance ──────────────────────────────────────────────────
class StudentRankingAttendanceSheet implements \Maatwebsite\Excel\Concerns\FromCollection, \Maatwebsite\Excel\Concerns\ShouldAutoSize, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithMapping, \Maatwebsite\Excel\Concerns\WithStyles, \Maatwebsite\Excel\Concerns\WithTitle
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function title(): string
    {
        return 'Top Attendance';
    }

    public function collection()
    {
        return $this->data;
    }

    public function headings(): array
    {
        return ['Rank', 'Student Code', 'Full Name', 'Total Sessions', 'Present', 'Attendance Rate (%)'];
    }

    public function map($row): array
    {
        static $i = 0;
        $i++;

        return [
            $i,
            $row->code,
            $row->userInformation?->full_name,
            $row->total_sessions,
            $row->present_count,
            round($row->attendance_rate, 2),
        ];
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}

// ── Sheet 2: Top Scores ──────────────────────────────────────────────────────
class StudentRankingScoreSheet implements \Maatwebsite\Excel\Concerns\FromCollection, \Maatwebsite\Excel\Concerns\ShouldAutoSize, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithMapping, \Maatwebsite\Excel\Concerns\WithStyles, \Maatwebsite\Excel\Concerns\WithTitle
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function title(): string
    {
        return 'Top Scores';
    }

    public function collection()
    {
        return $this->data;
    }

    public function headings(): array
    {
        return ['Rank', 'Student Code', 'Full Name', 'Average Score'];
    }

    public function map($row): array
    {
        static $i = 0;
        $i++;

        return [
            $i,
            $row->code,
            $row->userInformation?->full_name,
            round($row->average_score, 2),
        ];
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
