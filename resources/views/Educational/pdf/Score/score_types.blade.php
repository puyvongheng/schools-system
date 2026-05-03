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
        .text-bold { font-weight: bold; }
        .moul { font-family: 'Moul', serif; }
        .times { font-family: 'Times New Roman', serif; }
    </style>
</head>
<body>
    @include('Educational.pdf.components.header', ['title' => 'ការកំណត់ប្រភេទពិន្ទុ (Score Types)'])

    @component('Educational.pdf.components.table')
        @slot('thead')
            <tr>
                <th width="10%">ល.រ</th>
                <th width="40%">ឈ្មោះប្រភេទពិន្ទុ</th>
                <th width="25%">ពិន្ទុអប្បបរមា</th>
                <th width="25%">ពិន្ទុអតិបរមា</th>
            </tr>
        @endslot

        @foreach($scoreTypes as $index => $item)
            <tr>
                <td class="text-center times">{{ $index + 1 }}</td>
                <td>{{ $item->name }}</td>
                <td class="text-center times">{{ number_format($item->min_score, 2) }}</td>
                <td class="text-center times">{{ number_format($item->max_score, 2) }}</td>
            </tr>
        @endforeach
        <tr style="background-color: #f9f9f9; font-weight: bold;">
            <td colspan="3" class="text-right" style="text-align: right; padding-right: 10px;">សរុបពិន្ទុអតិបរមា៖</td>
            <td class="text-center times">{{ number_format($scoreTypes->sum('max_score'), 2) }}</td>
        </tr>
    @endcomponent

    <div style="margin-top: 20px; text-align: right;">
        <p>រៀបចំដោយ៖ {{ $exportedBy }}</p>
        <p>កាលបរិច្ឆេទ៖ {{ $date }}</p>
    </div>
</body>
</html>
