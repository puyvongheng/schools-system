<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: 'battambang', sans-serif;
            font-size: 10px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 15px;
        }
        .header h2 {
            margin: 0;
            color: #1890ff;
            font-family: 'muol', serif;
            font-size: 18px;
        }
        .major-title {
            background-color: #1890ff;
            color: white;
            padding: 8px 15px;
            font-family: 'muol', serif;
            font-size: 14px;
            margin-top: 20px;
            margin-bottom: 10px;
            border-radius: 4px;
        }
        .class-info {
            background-color: #f0f7ff;
            padding: 5px 10px;
            border-left: 4px solid #1890ff;
            margin-bottom: 10px;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 4px;
            text-align: center;
        }
        th {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
        .text-blue { color: #1890ff; }
        .text-red { color: #f5222d; }
        .page-break { page-break-after: always; }
        
        .footer {
            margin-top: 10px;
            text-align: right;
            font-size: 8px;
            color: #999;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $title }}</h2>
        <div style="font-size: 12px; margin-top: 3px;">ឆ្នាំសិក្សា: {{ $filters['academic_year'] }} | ឆមាស: {{ $filters['semester'] }}</div>
    </div>

    @foreach($groupedClasses as $majorName => $classes)
        <div class="major-title">
            ដេប៉ាតឺម៉ង់/ជំនាញ: {{ $majorName }}
        </div>

        @foreach($classes as $item)
            <div class="class-info">
                ថ្នាក់: {{ $item->major_full }} | ជំនាន់: {{ $item->generation }} | ឆ្នាំទី: {{ $item->year_level }} | វេន: {{ $item->shift }} 
                <span style="float: right;">ចំនួនសិស្ស: {{ $item->student_count }} នាក់</span>
            </div>

            <table>
                <thead>
                    <tr>
                        <th width="25">ល.រ</th>
                        <th width="70">អត្តលេខ</th>
                        <th>ឈ្មោះសិស្ស</th>
                        @foreach($item->subjects as $sub)
                            <th width="60">{{ $sub->name }}</th>
                        @endforeach
                        <th width="50">មធ្យម</th>
                        <th width="40">និទ្ទេស</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($item->students as $idx => $st)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="font-bold">{{ $st->code }}</td>
                        <td class="text-left font-bold">{{ $st->name }}</td>
                        @foreach($item->subjects as $sub)
                            @php 
                                $scoreData = $st->scores["sub_{$sub->id}"] ?? ['score' => 0, 'grade' => 'F'];
                            @endphp
                            <td>
                                <div class="font-bold {{ $scoreData['score'] < 50 ? 'text-red' : '' }}">{{ $scoreData['score'] }}</div>
                                <div style="font-size: 8px; color: #888;">{{ $scoreData['grade'] }}</div>
                            </td>
                        @endforeach
                        <td class="font-bold text-blue">{{ number_format($st->avg, 2) }}</td>
                        <td class="font-bold">{{ $st->grade }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background-color: #fdfdfd;">
                        <td colspan="3" class="font-bold">មធ្យមភាគថ្នាក់:</td>
                        @foreach($item->subjects as $sub)
                            @php
                                $subAvg = collect($item->students)->avg(fn($s) => $s->scores["sub_{$sub->id}"]['score'] ?? 0);
                            @endphp
                            <td class="font-bold text-blue">{{ number_format($subAvg, 2) }}</td>
                        @endforeach
                        <td class="font-bold text-blue">{{ number_format($item->avg_score, 2) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        @endforeach

        @if (!$loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach

    <div class="footer">
        កាលបរិច្ឆេទចេញរបាយការណ៍: {{ $date }} | ចេញដោយប្រព័ន្ធគ្រប់គ្រងសាលា
    </div>
</body>
</html>
