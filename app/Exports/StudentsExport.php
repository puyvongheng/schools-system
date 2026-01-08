<?php

namespace App\Exports;

use App\Models\StudentRegister;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentsExport implements FromCollection, WithHeadings
{
    public function collection()
    {
        return StudentRegister::all()->map(function ($s) {
            return [
                $s->id,
                $s->first_name,
                $s->last_name,
                $s->first_name_en,
                $s->last_name_en,
                $s->major_name,
                // ប្រសិនបើ URL រូបភាព
                !empty($s->img_url) ? asset($s->img_url) : '',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'ID',
            'First Name',
            'Last Name',
            'First Name EN',
            'Last Name EN',
            'Major Name',
            'Image URL',
        ];
    }
}
