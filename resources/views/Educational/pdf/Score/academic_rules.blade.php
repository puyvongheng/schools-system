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
    @include('Educational.pdf.components.header', ['title' => 'ច្បាប់សិក្សា (Academic Rules)'])

    @component('Educational.pdf.components.table')
        @slot('thead')
            <tr>
                <th width="10%">ល.រ</th>
                <th width="45%">ពិន្ទុជាប់អប្បបរមា (%)</th>
                <th width="45%">ភាគរយអវត្តមានអតិបរមា (%)</th>
            </tr>
        @endslot

        @foreach($rules as $index => $item)
            <tr>
                <td class="text-center times">{{ $index + 1 }}</td>
                <td class="text-center times">{{ number_format($item->min_passing_score, 2) }}%</td>
                <td class="text-center times">{{ $item->max_absence_percent }}%</td>
            </tr>
        @endforeach
    @endcomponent

    <div style="margin-top: 20px; text-align: right;">
        <p>រៀបចំដោយ៖ {{ $exportedBy }}</p>
        <p>កាលបរិច្ឆេទ៖ {{ $date }}</p>
    </div>
</body>
</html>
