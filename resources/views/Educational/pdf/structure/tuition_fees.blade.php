<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: 'Khmer OS Battambang', sans-serif;
            font-size: 11px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .moul { font-family: 'Moul', serif; }
        .times { font-family: 'Times New Roman', serif; }
    </style>
</head>
<body>
    @include('Educational.pdf.components.header', ['title' => 'រចនាសម្ព័ន្ធតម្លៃសិក្សា (Tuition Fee Structure)'])

    @component('Educational.pdf.components.table')
        @slot('thead')
            <tr>
                <th width="5%">ល.រ</th>
                <th width="15%">ឆ្នាំសិក្សា</th>
                <th width="30%">ដេប៉ាតឺម៉ង់ / ជំនាញ</th>
                <th width="15%">កម្រិតសិក្សា</th>
                <th width="10%">ឆ្នាំទី</th>
                <th width="15%">តម្លៃសិក្សា ($)</th>
                <th width="10%">ស្ថានភាព</th>
            </tr>
        @endslot

        @foreach($tuitionFees as $index => $item)
            <tr>
                <td class="text-center times">{{ $index + 1 }}</td>
                <td class="text-center">{{ $item->academicYear->name }}</td>
                <td>{{ $item->majorDegreeLevel->major->name }}</td>
                <td class="text-center">{{ $item->majorDegreeLevel->degreeLevel->name }}</td>
                <td class="text-center times">{{ $item->year_level }}</td>
                <td class="text-right text-bold times">${{ number_format($item->fee_amount, 2) }}</td>
                <td class="text-center">
                    <span style="color: {{ $item->is_active ? 'green' : 'red' }}">
                        {{ $item->is_active ? 'ដំណើរការ' : 'ផ្អាក' }}
                    </span>
                </td>
            </tr>
        @endforeach
    @endcomponent

    <div style="margin-top: 20px; text-align: right;">
        <p>រៀបចំដោយ៖ {{ $exportedBy }}</p>
        <p>កាលបរិច្ឆេទ៖ {{ $date }}</p>
    </div>
</body>
</html>
