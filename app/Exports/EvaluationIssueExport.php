<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class EvaluationIssueExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function collection()
    {
        return $this->data;
    }

    public function headings(): array
    {
        return [
            'ID',
            'Date',
            'Reporter',
            'Title',
            'Category',
            'Priority',
            'Status',
            'Resolution Note',
        ];
    }

    public function map($row): array
    {
        return [
            $row->id,
            $row->created_at->format('d/m/Y H:i'),
            $row->user->userInformation->full_name ?? ($row->user->email ?? 'Anonymous'),
            $row->title,
            $row->category,
            $row->priority,
            $row->status,
            $row->resolution_note ?? '-',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
