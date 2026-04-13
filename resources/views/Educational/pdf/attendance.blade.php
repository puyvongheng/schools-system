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
            font-size: 10px;
            color: #111;
            line-height: 1.3;
        }
        .muol { font-family: 'muol', serif; font-weight: bold; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        
        .header-section {
            margin-bottom: 15px;
        }
        .header-title {
            font-size: 14px;
            margin-bottom: 5px;
        }
        .header-subtitle {
            font-size: 12px;
            margin-bottom: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #000;
            padding: 3px;
            text-align: center;
            vertical-align: middle;
        }
        th {
            background-color: #fff;
            font-weight: bold;
        }
        .student-name {
            text-align: left;
            padding-left: 5px;
            white-space: nowrap;
        }
        
        .status-present { color: blue; }
        .status-absent { color: red; }
        .status-late { color: orange; }
        .status-tick { font-family: 'tacteng', sans-serif; font-size: 12px; }

        .info-row {
            margin-bottom: 5px;
            font-size: 11px;
        }
        
        .footer-table {
            margin-top: 20px;
            border: none;
        }
        .footer-table td {
            border: none;
            padding: 10px;
            vertical-align: top;
        }
        
        .signature-box {
            border: 1px solid #000;
            height: 80px;
            margin-top: 10px;
        }
        
        .note {
            margin-top: 10px;
            font-size: 10px;
        }

        /* Stack ticks style */
        .tick-stack {
            display: inline-block;
            line-height: 1;
            vertical-align: middle;
        }
        .tick-stack div {
            margin: -2px 0;
        }
    </style>
</head>
<body>
    <div class="header-section text-center">
        <div class="muol" style="font-size: 16px;">ព្រះរាជាណាចក្រកម្ពុជា</div>
        <div class="muol" style="font-size: 14px;">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
        <div style="margin-top: 10px; text-align: left;">
            <div class="muol" style="font-size: 13px;">សាកលវិទ្យាល័យជាតិមានជ័យ</div>
        </div>
        
        <div class="muol" style="font-size: 14px; margin-top: 15px;">
            បញ្ជីសម្រង់វត្តមាននិស្សិតជំនាន់ទី{{ $academicYear?->generations ?? '.....' }} 
            {{ $semester?->name ?? '.....' }} ឆ្នាំទី{{ $yearLevel ?? '.....' }} 
            ថ្នាក់{{ $degreeLevel?->name ?? '.....' }}
        </div>
        
        <div style="margin-top: 5px; font-size: 12px;">
            <span class="muol">ជំនាញៈ</span> {{ $major?->name ?? '..................' }} 
            <span class="muol">មហាវិទ្យាល័យ</span>{{ $faculty?->name ?? '..................' }}
        </div>
        
        <div style="margin-top: 5px; font-size: 12px;">
            <span class="muol">ឆ្នាំសិក្សា៖</span> {{ $academicYear?->name ?? '..........' }} 
            <span class="muol">វេនសិក្សា</span> ({{ $shift?->name_kh ?? ($shift?->name ?? '..........') }})
        </div>
        
        <div style="margin-top: 5px; font-size: 12px; margin-bottom: 10px;">
            <span class="muol">មុខវិជ្ជា:</span> {{ $subject?->name ?? '..................' }}
        </div>
    </div>

    @php
        $monthStr = $filters['month'] ?? now()->format('Y-m');
        $carbon = \Carbon\Carbon::createFromFormat('Y-m', $monthStr);
        $daysInMonth = $carbon->daysInMonth;
        
        // Find dates that have attendance for this month/subject
        $attendanceDates = [];
        foreach($students as $s) {
            foreach($s->attendances as $a) {
                $fdate = \Carbon\Carbon::parse($a->attendance_date)->format('j/n/Y');
                if(!in_array($fdate, $attendanceDates)) {
                    $attendanceDates[] = $fdate;
                }
            }
        }
        sort($attendanceDates);
        
        // If no attendance, just show some columns as placeholders or current month days
        if (empty($attendanceDates)) {
             // For preview purpose or if empty, maybe show 1st three days?
             // But the user might want to see ALL columns or just specific ones.
             // Usually teacher wants a blank sheet or specific dates.
             // If we have filters, we might want to show all days of the month.
        }

        // According to screenshot, columns are specific dates.
        // Let's decide how many columns to show. 
        // If we want to match typical Khmer university sheets, they often have 15-30 slots.
        // But the screenshot shows specific dates like 31/3/2025.
        
        // Let's use all days of the month for now, or just the ones with data?
        // Actually, the screenshot only shows 3 date columns. 
        // I will use a loop for the month's days but maybe filter for school days?
        // For simplicity and matching the request, I'll show columns for the whole month but compact.
    @endphp

    <table>
        <thead>
            <tr>
                <th width="25">លរ</th>
                <th width="120">គោត្តនាម-នាម</th>
                <th width="100">អក្សរឡាតាំង</th>
                <th width="30">ភេទ</th>
                <th width="80">ថ្ងៃខែឆ្នាំកំណើត</th>
                <th width="60">ប្រភេទសិក្សា</th>
                @for($i = 1; $i <= $daysInMonth; $i++)
                    @php 
                        $d = $carbon->copy()->day($i);
                    @endphp
                    <th width="25" style="font-size: 8px; writing-mode: vertical-rl; transform: rotate(180deg);">
                        {{ $d->format('d/m/Y') }}
                    </th>
                @endfor
            </tr>
        </thead>
        <tbody>
            @foreach($students as $index => $student)
                @php
                    $attendanceMap = $student->attendances->groupBy(function($a) {
                        return \Carbon\Carbon::parse($a->attendance_date)->format('j');
                    });
                @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="student-name">{{ $student->userInformation->full_name_kh ?? '-' }}</td>
                    <td class="student-name">{{ $student->userInformation->full_latin_name ?? '-' }}</td>
                    <td>{{ $student->userInformation->gender == 'female' ? 'ស្រី' : 'ប្រុស' }}</td>
                    <td>{{ $student->userInformation->dob ? \Carbon\Carbon::parse($student->userInformation->dob)->format('d/m/Y') : '-' }}</td>
                    <td>{{ $student->enrollments->first()?->type ?? 'បង់ថ្លៃ' }}</td>
                    
                    @for($i = 1; $i <= $daysInMonth; $i++)
                        <td>
                            <div class="tick-stack">
                                @for($s = 1; $s <= ($max_sessions ?? 3); $s++)
                                    @php
                                        $dayAtts = $attendanceMap->get($i);
                                        $att = $dayAtts ? $dayAtts->where('session', $s)->first() : null;
                                        $status = $att ? $att->status : '';
                                    @endphp
                                    @if($status == 'present')
                                        <div style="color: blue; font-size: 8px;">✔️</div>
                                    @elseif($status == 'absent')
                                        <div style="color: red; font-size: 8px;">A</div>
                                    @elseif($status == 'late')
                                        <div style="color: orange; font-size: 8px;">L</div>
                                    @elseif($status == 'excused')
                                        <div style="color: green; font-size: 8px;">E</div>
                                    @elseif($status == 'permission')
                                        <div style="color: purple; font-size: 8px;">C</div>
                                    @else
                                        <div style="color: #ccc; font-size: 8px;">-</div>
                                    @endif
                                @endfor
                            </div>
                        </td>
                    @endfor
                </tr>
            @endforeach
            
            <!-- Additional empty rows to match the style if student count is small -->
            @for($i = count($students); $i < 5; $i++)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td></td><td></td><td></td><td></td><td></td>
                    @for($j = 1; $j <= $daysInMonth; $j++)
                        <td></td>
                    @endfor
                </tr>
            @endfor
        </tbody>
    </table>

    <table class="footer-table">
        <tr>
            <td width="50%">
                <div class="muol">ហត្ថលេខាគ្រូបង្រៀន</div>
                <table style="width: 250px; margin-top: 10px;">
                    <tr>
                        <td class="text-left" width="80">ម៉ោងទី១</td>
                        <td class="text-left" style="border: 1px solid #000; height: 25px;">Teacher name</td>
                    </tr>
                    <tr>
                        <td class="text-left">ម៉ោងទី២</td>
                        <td class="text-left" style="border: 1px solid #000; height: 25px;">Teacher name</td>
                    </tr>
                    <tr>
                        <td class="text-left">ម៉ោងទី៣</td>
                        <td class="text-left" style="border: 1px solid #000; height: 25px;">Teacher name</td>
                    </tr>
                </table>
            </td>
            <td width="50%" class="text-right">
                <div style="margin-bottom: 60px;">ថ្ងៃទី....... ខែ....... ឆ្នាំ២០...</div>
                <div class="muol" style="margin-right: 40px;">ហត្ថលេខា</div>
            </td>
        </tr>
    </table>

    <div class="note">
        ណាំ៖ P = ច្បាប់, L = យឺត, A = អវត្តមាន , ✔️ = វត្តមាន
    </div>
</body>
</html>
