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
    @include('Educational.pdf.components.header', [
        'title' => "បញ្ជីសម្រង់វត្តមាននិស្សិតជំនាន់ទី" . ($academicYear?->generations ?? '.....') . " " . ($semester?->name ?? '.....') . " ឆ្នាំទី" . ($yearLevel ?? '.....') . " ថ្នាក់" . ($degreeLevel?->name ?? '.....'),
        'exportedBy' => $exportedBy ?? 'N/A',
        'date' => $date ?? now()->format('d/m/Y')
    ])
    

    <div class="text-center" style="margin-bottom: 15px;">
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

    @php
        // Group teacher attendances by date to define our day columns
        $taughtDates = $teacherAttendances->groupBy(function($ta) {
            return $ta->attendance_date->format('Y-m-d');
        });
        $columnCount = $taughtDates->count();
    @endphp

    @component('Educational.pdf.components.table')
        @slot('thead')
            <tr>
                <th width="25">លរ</th>
                <th width="120">គោត្តនាម-នាម</th>
                <th width="100">អក្សរឡាតាំង</th>
                <th width="30">ភេទ</th>
                <th width="80">ថ្ងៃខែឆ្នាំកំណើត</th>
                <th width="60">ប្រភេទសិក្សា</th>
                
                @foreach($taughtDates as $date => $sessions)
                    <th width="35" style="font-size: 8px; vertical-align: middle;">
                        {{ \Carbon\Carbon::parse($date)->format('d/m/y') }}
                    </th>
                @endforeach

                @for($i = $columnCount; $i < 15; $i++)
                    <th width="35"></th>
                @endfor
                
                {{-- Summary Columns --}}
                <th width="30" style="background-color: #f8f9fa; color: blue;">P</th>
                <th width="30" style="background-color: #f8f9fa; color: red;">A</th>
                <th width="30" style="background-color: #f8f9fa; color: orange;">L</th>
                <th width="30" style="background-color: #f8f9fa; color: green;">E</th>
                <th width="30" style="background-color: #f8f9fa; color: purple;">C</th>
            </tr>
        @endslot

        @foreach($students as $index => $student)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td class="student-name">{{ $student->userInformation->full_name_kh ?? '-' }}</td>
                <td class="student-name">{{ $student->userInformation->full_latin_name ?? '-' }}</td>
                <td>{{ $student->userInformation->gender == 'female' ? 'ស្រី' : 'ប្រុស' }}</td>
                <td>{{ $student->userInformation->dob ? \Carbon\Carbon::parse($student->userInformation->dob)->format('d/m/Y') : '-' }}</td>
                <td>{{ $student->enrollments->first()?->type ?? 'បង់ថ្លៃ' }}</td>
                
                @foreach($taughtDates as $date => $sessions)
                    <td style="padding: 2px 0;">
                        <div class="tick-stack" style="display: flex; flex-direction: column; align-items: center; justify-content: center; line-height: 1.1;">
                            @for($s = 1; $s <= $max_sessions; $s++)
                                @php
                                    $targetDate = \Carbon\Carbon::parse($date)->format('Y-m-d');
                                    $att = $student->attendances
                                        ->filter(function($a) use ($targetDate, $s) {
                                            $aDate = \Carbon\Carbon::parse($a->attendance_date)->format('Y-m-d');
                                            $sSession = (int)($a->session ?: 1);
                                            return $aDate === $targetDate && $sSession === (int)$s;
                                        })
                                        ->first();
                                    $status = $att ? $att->status : '';
                                @endphp
                                <div style="font-size: 8px; font-weight: bold; border-bottom: 1px solid #f5f5f5; width: 100%; text-align: center;">
                                    @if($status == 'present')
                                        <span style="color: blue;">P</span>
                                    @elseif($status == 'absent')
                                        <span style="color: red;">A</span>
                                    @elseif($status == 'late')
                                        <span style="color: orange;">L</span>
                                    @elseif($status == 'excused')
                                        <span style="color: green;">E</span>
                                    @elseif($status == 'permission')
                                        <span style="color: purple;">C</span>
                                    @else
                                        <span style="color: #eee;">-</span>
                                    @endif
                                </div>
                            @endfor
                        </div>
                    </td>
                @endforeach

                @for($i = $columnCount; $i < 15; $i++)
                    <td></td>
                @endfor

                {{-- Summary Totals --}}
                <td style="background-color: #f0f7ff; font-weight: bold; color: blue;">{{ $student->attendances->where('status', 'present')->count() ?: '' }}</td>
                <td style="background-color: #fff9f9; font-weight: bold; color: red;">{{ $student->attendances->where('status', 'absent')->count() ?: '' }}</td>
                <td style="background-color: #fffbef; font-weight: bold; color: orange;">{{ $student->attendances->where('status', 'late')->count() ?: '' }}</td>
                <td style="background-color: #f0fdf4; font-weight: bold; color: green;">{{ $student->attendances->where('status', 'excused')->count() ?: '' }}</td>
                <td style="background-color: #f5f3ff; font-weight: bold; color: purple;">{{ $student->attendances->where('status', 'permission')->count() ?: '' }}</td>
            </tr>
        @endforeach
        

    @endcomponent

    <table class="footer-table">
        <tr>
            <td width="60%">
                <div class="muol">ហត្ថលេខាគ្រូបង្រៀន</div>
                <table style="width: 300px; margin-top: 10px;">
                    @for($s = 1; $s <= $max_sessions; $s++)
                        <tr>
                            <td class="text-left" width="80">វេនទី{{ $s }}</td>
                            <td class="text-left" style="border: 1px solid #000; height: 25px; padding-left: 5px; font-size: 8px;">
                                @php
                                    $tAtt = $teacherAttendances->where('session', $s)->first();
                                @endphp
                                {{ $tAtt ? ($tAtt->teacher?->userInformation?->full_name_kh ?? $tAtt->teacher?->userInformation?->name ?? '..................') : '..................' }}
                            </td>
                        </tr>
                    @endfor
                </table>
            </td>
            <td width="50%" class="text-right">
                <div style="margin-bottom: 60px;">ថ្ងៃទី....... ខែ....... ឆ្នាំ២០...</div>
                <div class="muol" style="margin-right: 40px;">ហត្ថលេខា</div>
            </td>
        </tr>
    </table>

    <div class="note" style="border-top: 1px solid #ddd; padding-top: 5px; margin-top: 20px;">
        <span class="muol">ចំណាំ៖</span> 
        <span style="color: blue; font-weight: bold;">P</span> = វត្តមាន (Present), 
        <span style="color: red; font-weight: bold;">A</span> = អវត្តមាន (Absent), 
        <span style="color: orange; font-weight: bold;">L</span> = យឺត (Late), 
        <span style="color: green; font-weight: bold;">E</span> = យឺតមានច្បាប់ (Excused), 
        <span style="color: purple; font-weight: bold;">C</span> = ច្បាប់ (Permission)
    </div>
</body>
</html>
