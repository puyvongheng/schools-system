<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>Curriculum Report</title>
    <style>
        @page {
            margin: 10mm;
        }
        body {
            font-family: 'battambang', sans-serif;
            font-size: 11px;
            color: #333;
            line-height: 1.4;
        }
        .muol { font-family: 'muol', serif; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .mb-2 { margin-bottom: 20px; }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #000;
            padding: 6px;
            text-align: center;
            vertical-align: middle;
        }
        th {
            background-color: #f2f2f2;
        }
        .header-table td {
            border: none;
            text-align: left;
            vertical-align: top;
        }
        .subject-list {
            text-align: left;
            padding-left: 5px;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td width="50%">
                    <div class="muol">សាកលវិទ្យាល័យជាតិមានជ័យ</div>
                    <div>National Meanchey University</div>
                    <div style="margin-top: 10px;">
                        <strong>ជំនាញ:</strong> {{ $major->name ?? 'ទាំងអស់' }}<br>
                        <strong>ឆ្នាំសិក្សា:</strong> {{ $academicYear->name ?? 'ទាំងអស់' }}<br>
                    </div>
                </td>
                <td width="50%" class="text-right">
                    <div class="muol">ព្រះរាជាណាចក្រកម្ពុជា</div>
                    <div class="muol">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
                    <div style="margin-top: 10px;">
                        <strong>កាលបរិច្ឆេទ:</strong> {{ $date }}<br>
                        <strong>រៀបចំដោយ:</strong> {{ $exportedBy }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <h2 class="text-center muol">របាយការណ៍កម្មវិធីសិក្សា</h2>

    @if(isset($groupedData) && count($groupedData) > 0)
        @foreach($groupedData as $groupName => $items)
            <div style="margin-top: 20px; page-break-inside: avoid;">
                <h3 class="muol">{{ $reportType === 'major' ? 'ជំនាញ:' : 'ឆ្នាំសិក្សា:' }} {{ $groupName }}</h3>
                <table>
                    <thead>
                        <tr>
                            <th width="30">ល.រ</th>
                            <th>{{ $reportType === 'major' ? 'ឆ្នាំសិក្សា' : 'ជំនាញ' }}</th>
                            <th>ឆមាស</th>
                            <th>ឆ្នាំ</th>
                            <th>វេន</th>
                            <th>ក្រុម</th>
                            <th>តម្លៃ</th>
                            <th>មុខវិជ្ជា</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $idx => $cur)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>{{ $reportType === 'major' ? ($cur->academicYear?->name) : ($cur->majorDegreeLevel?->major?->name) }}</td>
                                <td>{{ $cur->semester?->name }}</td>
                                <td>ឆ្នាំ{{ $cur->year_level }}</td>
                                <td>{{ $cur->studyShift?->name }}</td>
                                <td>{{ $cur->group }}</td>
                                <td>{{ $cur->price ? '$' . $cur->price : '-' }}</td>
                                <td class="subject-list">
                                    @foreach($cur->subjects as $sub)
                                        • {{ $sub->name }} ({{ $sub->pivot->is_required ? 'R' : 'O' }})<br>
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    @elseif($reportType === 'analytics')
        <table>
            <thead>
                <tr>
                    <th width="30">ល.រ</th>
                    <th>ជំនាញ/ឆ្នាំសិក្សា/វេន</th>
                    <th>សរុប</th>
                    <th>ស្រី</th>
                    <th>ប្រុស</th>
                    <th>បង់រួច</th>
                    <th>កាលវិភាគ</th>
                    <th>ពិន្ទុ</th>
                </tr>
            </thead>
            <tbody>
                @foreach($curriculums as $index => $cur)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td style="text-align: left;">
                            <strong>{{ $cur->majorDegreeLevel?->major?->name }}</strong><br>
                            <small>{{ $cur->academicYear?->name }} - {{ $cur->studyShift?->name }} (ឆ្នាំ{{ $cur->year_level }})</small>
                        </td>
                        <td>{{ $cur->student_count }}</td>
                        <td>{{ $cur->female_count }}</td>
                        <td>{{ $cur->male_count }}</td>
                        <td>{{ $cur->paid_count }}</td>
                        <td>
                            @if($cur->has_timetable)
                                <span style="color: green;">✔ មាន</span>
                            @else
                                <span style="color: red;">✘ គ្មាន</span>
                            @endif
                        </td>
                        <td>
                            @if($cur->has_scores)
                                <span style="color: green;">✔ មាន</span>
                            @else
                                <span style="color: red;">✘ គ្មាន</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <table>
            <thead>
                <tr>
                    <th width="30">ល.រ</th>
                    <th>ឆ្នាំសិក្សា</th>
                    <th>ឆមាស</th>
                    <th>ឆ្នាំ</th>
                    <th>ជំនាញ/កម្រិត</th>
                    <th>វេន</th>
                    <th>ក្រុម</th>
                    <th>តម្លៃ</th>
                    <th>មុខវិជ្ជា</th>
                </tr>
            </thead>
            <tbody>
                @foreach($curriculums as $index => $cur)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $cur->academicYear?->name }}</td>
                        <td>{{ $cur->semester?->name }}</td>
                        <td>ឆ្នាំ{{ $cur->year_level }}</td>
                        <td style="text-align: left;">
                            {{ $cur->majorDegreeLevel?->major?->name }}<br>
                            <small>({{ $cur->majorDegreeLevel?->degreeLevel?->name }})</small>
                        </td>
                        <td>{{ $cur->studyShift?->name }}</td>
                        <td>{{ $cur->group }}</td>
                        <td>{{ $cur->price ? '$' . $cur->price : '-' }}</td>
                        <td class="subject-list">
                            @foreach($cur->subjects as $sub)
                                • {{ $sub->name }} ({{ $sub->pivot->is_required ? 'R' : 'O' }})<br>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div style="margin-top: 40px;">
        <table class="header-table">
            <tr>
                <td width="33%" class="text-center">
                    <div>កាលបរិច្ឆេទ ....... ខែ ....... ឆ្នាំ .......</div>
                    <div class="muol">ហត្ថលេខាអ្នករៀបចំ</div>
                </td>
                <td width="33%"></td>
                <td width="33%" class="text-center">
                    <div>កាលបរិច្ឆេទ ....... ខែ ....... ឆ្នាំ .......</div>
                    <div class="muol">ហត្ថលេខាប្រធានដេប៉ាតឺម៉ង់</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
