<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>Attendance Report</title>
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
            padding: 4px;
            text-align: center;
        }
        th {
            background-color: #f2f2f2;
        }
        .student-name {
            text-align: left;
            padding-left: 8px;
            white-space: nowrap;
        }
        .header-table td {
            border: none;
            text-align: left;
            vertical-align: top;
        }
        .status-P { color: green; font-weight: bold; }
        .status-A { color: red; font-weight: bold; }
        .status-L { color: orange; font-weight: bold; }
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
                        <strong>ជំនាញ:</strong> {{ $major->name ?? '-' }}<br>
                        <strong>ឆ្នាំសិក្សា:</strong> {{ $academicYear->name ?? '-' }}<br>
                        <strong>មុខវិជ្ជា:</strong> {{ $subject->name ?? 'ទាំងអស់' }}
                    </div>
                </td>
                <td width="50%" class="text-right">
                    <div class="muol">ព្រះរាជាណាចក្រកម្ពុជា</div>
                    <div class="muol">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
                    <div style="margin-top: 10px;">
                        <strong>ខែ:</strong> {{ $monthName }}<br>
                        <strong>កាលបរិច្ឆេទ:</strong> {{ $date }}<br>
                        <strong>រៀបចំដោយ:</strong> {{ $exportedBy }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <h2 class="text-center muol">បញ្ជីវត្តមានសិស្ស</h2>

    @php
        $monthStr = $filters['month'] ?? now()->format('Y-m');
        $carbon = \Carbon\Carbon::createFromFormat('Y-m', $monthStr);
        $daysInMonth = $carbon->daysInMonth;
    @endphp

    <table>
        <thead>
            <tr>
                <th rowspan="2" width="30">ល.រ</th>
                <th rowspan="2" width="60">អត្តលេខ</th>
                <th rowspan="2">គោត្តនាម និងនាម</th>
                <th colspan="{{ $daysInMonth }}">កាលបរិច្ឆេទក្នុងខែ {{ $carbon->format('m') }}</th>
                <th colspan="3">សរុប</th>
            </tr>
            <tr>
                @for($i = 1; $i <= $daysInMonth; $i++)
                    <th width="20">{{ $i }}</th>
                @endfor
                <th width="25">P</th>
                <th width="25">A</th>
                <th width="25">L</th>
            </tr>
        </thead>
        <tbody>
            @foreach($students as $index => $student)
                @php
                    $presents = 0;
                    $absents = 0;
                    $leaves = 0;
                    $attendanceMap = $student->attendances->keyBy(function($a) {
                        return \Carbon\Carbon::parse($a->attendance_date)->format('j');
                    });
                @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $student->code }}</td>
                    <td class="student-name">
                        {{ $student->userInformation->full_name ?? ($student->userInformation->first_name . ' ' . $student->userInformation->last_name) }}
                    </td>
                    @for($i = 1; $i <= $daysInMonth; $i++)
                        @php
                            $att = $attendanceMap->get($i);
                            $status = '';
                            if ($att) {
                                switch($att->status) {
                                    case 'present': $status = 'P'; $presents++; break;
                                    case 'absent': $status = 'A'; $absents++; break;
                                    case 'permission': $status = 'L'; $leaves++; break;
                                }
                            }
                        @endphp
                        <td class="status-{{ $status }}">{{ $status }}</td>
                    @endfor
                    <td>{{ $presents }}</td>
                    <td>{{ $absents }}</td>
                    <td>{{ $leaves }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-top: 30px;">
        <table class="header-table">
            <tr>
                <td width="33%" class="text-center">
                    <div>កាលបរិច្ឆេទ ....... ខែ ....... ឆ្នាំ .......</div>
                    <div class="muol">ហត្ថលេខាគ្រូបង្រៀន</div>
                </td>
                <td width="33%" class="text-center">
                </td>
                <td width="33%" class="text-center">
                    <div>កាលបរិច្ឆេទ ....... ខែ ....... ឆ្នាំ .......</div>
                    <div class="muol">ហត្ថលេខាប្រធានដេប៉ាតឺម៉ង់</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
