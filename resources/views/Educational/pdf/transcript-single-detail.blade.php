<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>Transcript Detail</title>
    <style>
        body {
            font-family: 'battambang', sans-serif;
            font-size: 10pt;
            color: #222;
            line-height: 1.5;
        }
        table { border-collapse: collapse; width: 100%; }
        .text-center { text-align: center; }
        .text-right  { text-align: right; }
        .font-moul   { font-family: 'muol', serif; }

        .info-table td { padding: 3px 6px; }

        /* Main score table */
        .score-table th, .score-table td {
            border: 1px solid #555;
            padding: 5px 7px;
        }
        .score-table th {
            background-color: #dce6f1;
            font-weight: bold;
        }

        /* Year row */
        .year-row td {
            background-color: #2e4e8e !important;
            color: #fff !important;
            font-weight: bold;
            font-size: 11pt;
            padding: 6px 10px;
        }

        /* Semester row */
        .sem-row td {
            background-color: #c6d9f1 !important;
            font-weight: bold;
            font-style: italic;
            font-size: 10pt;
        }

        /* Detail sub-rows */
        .detail-row td {
            background-color: #f8f8f8;
            font-size: 9pt;
            color: #555;
            padding: 3px 10px;
            border-left: 1px solid #ccc;
            border-right: 1px solid #ccc;
            border-bottom: 1px dotted #ccc;
        }

        /* Totals */
        .sem-total td {
            background-color: #eaf2ff !important;
            font-weight: bold;
        }
        .year-total td {
            background-color: #d5e8ff !important;
            font-weight: bold;
        }
        .grand-total td {
            background-color: #1890ff !important;
            color: #fff !important;
            font-weight: bold;
            font-size: 11pt;
        }

        /* Summary box */
        .summary-table {
            width: 55%;
            float: right;
            margin-top: 16px;
            border: 2px solid #2e4e8e;
        }
        .summary-table td {
            padding: 7px 12px;
            border-bottom: 1px solid #bcd;
        }
        .clearfix::after { content: ""; clear: both; display: table; }

        /* Badge-like grade */
        .grade-a  { color: #006f2e; font-weight: bold; }
        .grade-b  { color: #1890ff; font-weight: bold; }
        .grade-c  { color: #d48000; font-weight: bold; }
        .grade-f  { color: #c0392b; font-weight: bold; }
    </style>
</head>
<body>

    {{-- ── HEADER ──────────────────────────────────────────────────── --}}
    <table>
        <tr>
            <td width="25%" class="text-center">
                <div class="font-moul" style="font-size:13pt;">សកលវិទ្យាល័យ</div>
                <div style="font-size:9pt;">UNIVERSITY NAME</div>
            </td>
            <td width="50%" class="text-center">
                <div class="font-moul" style="font-size:13pt;">ព្រះរាជាណាចក្រកម្ពុជា</div>
                <div class="font-moul" style="font-size:11pt;">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
            </td>
            <td width="25%"></td>
        </tr>
    </table>

    <div class="text-center font-moul" style="font-size:15pt; margin:14px 0 6px; text-decoration:underline;">
        ព្រឹត្តិបត្រពិន្ទុលម្អិត (OFFICIAL TRANSCRIPT – DETAILED)
    </div>

    {{-- ── STUDENT INFO ─────────────────────────────────────────────── --}}
    <table class="info-table" style="margin-bottom:12px; border:1px solid #aaa; border-radius:4px;">
        <tr>
            <td width="18%"><strong>អត្តលេខ:</strong></td>
            <td width="32%">{{ $student['code'] }}</td>
            <td width="18%"><strong>ឯកទេស:</strong></td>
            <td width="32%">{{ $student['major'] }}</td>
        </tr>
        <tr>
            <td><strong>ឈ្មោះខ្មែរ:</strong></td>
            <td class="font-moul">{{ $student['name_kh'] }}</td>
            <td><strong>កម្រិត:</strong></td>
            <td>{{ $student['degree'] }}</td>
        </tr>
        <tr>
            <td><strong>ឈ្មោះ Latin:</strong></td>
            <td><strong>{{ $student['name_latin'] }}</strong></td>
            <td><strong>ភេទ / DOB:</strong></td>
            <td>{{ $student['gender'] }} / {{ $student['dob'] }}</td>
        </tr>
    </table>

    {{-- ── SCORE TABLE ──────────────────────────────────────────────── --}}
    <table class="score-table">
        <thead>
            <tr>
                <th width="4%">ល.រ</th>
                <th width="38%">មុខវិជ្ជា / ប្រភេទពិន្ទុ</th>
                <th width="9%">ក្រេឌីត</th>
                <th width="13%">ពិន្ទុ</th>
                <th width="14%">Max</th>
                <th width="10%">Grade</th>
                <th width="12%">GPA Pt</th>
            </tr>
        </thead>
        <tbody>
        @if(count($academic_history) > 0)
            @foreach($academic_history as $yearGroup)

                {{-- Year header --}}
                <tr class="year-row">
                    <td colspan="7">
                        &#9658; ឆ្នាំសិក្សា (Academic Year): {{ $yearGroup['year'] }}
                    </td>
                </tr>

                @foreach($yearGroup['semesters'] as $semester)

                    {{-- Semester header --}}
                    <tr class="sem-row">
                        <td colspan="7">&nbsp;&nbsp;&nbsp;&#10148; {{ $semester['semester_name'] }}</td>
                    </tr>

                    @foreach($semester['courses'] as $idx => $course)
                        {{-- Subject row --}}
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td><strong>{{ $course['subject'] }}</strong></td>
                            <td class="text-center">{{ $course['credits'] }}</td>
                            <td class="text-center">{{ $course['score'] }}</td>
                            <td class="text-center">—</td>
                            <td class="text-center
                                @if(in_array($course['grade'],['A']))grade-a
                                @elseif(in_array($course['grade'],['B+','B']))grade-b
                                @elseif(in_array($course['grade'],['C+','C']))grade-c
                                @else grade-f @endif">
                                {{ $course['grade'] }}
                            </td>
                            <td class="text-center">{{ number_format($course['gpa_point'], 2) }}</td>
                        </tr>

                        {{-- Detail sub-rows --}}
                        @if(!empty($course['details']))
                            @foreach($course['details'] as $detail)
                            <tr class="detail-row">
                                <td></td>
                                <td>&nbsp;&nbsp;&nbsp;&#8627; {{ $detail['type'] }}</td>
                                <td></td>
                                <td class="text-center">{{ $detail['score'] }}</td>
                                <td class="text-center">{{ $detail['max'] }}</td>
                                <td></td>
                                <td></td>
                            </tr>
                            @endforeach
                        @endif

                    @endforeach

                    {{-- Semester total --}}
                    <tr class="sem-total">
                        <td colspan="2" class="text-right">សរុបឆមាស:</td>
                        <td class="text-center">{{ $semester['credits'] }}</td>
                        <td colspan="3" class="text-right">GPA ឆមាស:</td>
                        <td class="text-center">{{ number_format($semester['gpa'], 2) }}</td>
                    </tr>

                @endforeach

                {{-- Year total --}}
                <tr class="year-total">
                    <td colspan="2" class="text-right">សរុបប្រចាំឆ្នាំ:</td>
                    <td class="text-center">{{ $yearGroup['total_credits'] }}</td>
                    <td colspan="3" class="text-right">GPA ប្រចាំឆ្នាំ:</td>
                    <td class="text-center">{{ number_format($yearGroup['annual_gpa'], 2) }}</td>
                </tr>

            @endforeach

            {{-- Grand total --}}
            <tr class="grand-total">
                <td colspan="2" class="text-right">&#9733; ក្រេឌីតសរុបទាំងអស់:</td>
                <td class="text-center">{{ $total_credits }}</td>
                <td colspan="3" class="text-right">&#9733; GPA សរុប (Cum. GPA):</td>
                <td class="text-center">{{ number_format($cum_gpa, 2) }}</td>
            </tr>

        @else
            <tr><td colspan="7" class="text-center">គ្មានទិន្នន័យពិន្ទុ (No Score Data)</td></tr>
        @endif
        </tbody>
    </table>

    {{-- ── SUMMARY BOX ──────────────────────────────────────────────── --}}
    <div class="clearfix" style="margin-top:20px;">
        <table class="summary-table">
            <tr><td width="65%"><strong>ក្រេឌីតសរុប (Total Credits):</strong></td>
                <td class="text-right"><strong>{{ $total_credits }}</strong></td></tr>
            <tr><td><strong>GPA សរុប (Cumulative GPA):</strong></td>
                <td class="text-right"><strong>{{ number_format($cum_gpa, 2) }} / 4.00</strong></td></tr>
            <tr><td><strong>កាលបរិច្ឆេទបោះពុម្ព:</strong></td>
                <td class="text-right">{{ date('d/m/Y') }}</td></tr>
        </table>
    </div>

    {{-- ── SIGNATURE ────────────────────────────────────────────────── --}}
    <table width="100%" style="margin-top:50px;">
        <tr>
            <td width="50%"></td>
            <td width="50%" class="text-center">
                <div>រាជធានីភ្នំពេញ, ថ្ងៃទី {{ date('d') }} ខែ {{ date('m') }} ឆ្នាំ {{ date('Y') }}</div>
                <br><br><br><br>
                <div class="font-moul">ប្រធានផ្នែករដ្ឋបាលសិក្សា</div>
                <div>(REGISTRAR)</div>
            </td>
        </tr>
    </table>

</body>
</html>
