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
    @include('Educational.pdf.components.header', ['title' => 'ការកំណត់ថ្នាក់ពិន្ទុ (Grade Settings)'])

    @component('Educational.pdf.components.table')
        @slot('thead')
            <tr>
                <th width="5%">ល.រ</th>
                <th width="20%">ឆ្នាំសិក្សា</th>
                <th width="10%">និទ្ទេស</th>
                <th width="15%">ពិន្ទុអប្បបរមា</th>
                <th width="15%">ពិន្ទុអតិបរមា</th>
                <th width="10%">កម្រិតមធ្យម</th>
                <th width="15%">ស្ថានភាព</th>
                <th width="10%">ពណ៌នា</th>
            </tr>
        @endslot

        @php $currentYear = null; @endphp
        @foreach($gradeSettings as $index => $item)
            @if($currentYear != $item->academic_year_id)
                <tr style="background-color: #f0f0f0;">
                    <td colspan="8" class="text-bold">ឆ្នាំសិក្សា៖ {{ $item->academicYear->name }}</td>
                </tr>
                @php $currentYear = $item->academic_year_id; @endphp
            @endif
            <tr>
                <td class="text-center times">{{ $index + 1 }}</td>
                <td class="text-center">{{ $item->academicYear->name }}</td>
                <td class="text-center text-bold times">{{ $item->grade }}</td>
                <td class="text-center times">{{ number_format($item->min_score, 2) }}</td>
                <td class="text-center times">{{ number_format($item->max_score, 2) }}</td>
                <td class="text-center times">{{ number_format($item->grade_point, 2) }}</td>
                <td class="text-center">
                    <span style="color: {{ $item->is_passing ? 'green' : 'red' }}">
                        {{ $item->is_passing ? 'ជាប់' : 'ធ្លាក់' }}
                    </span>
                </td>
                <td>{{ $item->description }}</td>
            </tr>
        @endforeach
    @endcomponent

    <div style="margin-top: 20px; text-align: right;">
        <p>រៀបចំដោយ៖ {{ $exportedBy }}</p>
        <p>កាលបរិច្ឆេទ៖ {{ $date }}</p>
    </div>
</body>
</html>
