<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>Student Score Transcript</title>
    <style>
        body {
            font-family: 'battambang', sans-serif;
            font-size: 9pt;
            color: #222;
            line-height: 1.4;
        }

        .font-moul { font-family: 'muol', serif; }
        .text-center { text-align: center; }
        .text-right  { text-align: right; }

        table { border-collapse: collapse; }

        /* ── Header ── */
        .header-table { width: 100%; margin-bottom: 8px; }
        .header-table td { vertical-align: middle; }

        /* ── Info ── */
        .info-table { width: 100%; margin-bottom: 10px; }
        .info-table td { padding: 2px 6px; }

        /* ── Main score table ── */
        .score-table {
            width: 100%;
            border-collapse: collapse;
        }
        .score-table th, .score-table td {
            border: 1px solid #666;
            padding: 4px 5px;
            vertical-align: middle;
        }
        .score-table thead th {
            background-color: #1f4e8c;
            color: #fff;
            font-weight: bold;
            text-align: center;
            font-size: 8pt;
        }
        .score-table thead .sub-header th {
            background-color: #2e75b6;
            color: #fff;
            font-size: 7.5pt;
        }

        /* Rank cells */
        .rank-1  { background-color: #ffd700 !important; font-weight: bold; }
        .rank-2  { background-color: #c0c0c0 !important; font-weight: bold; }
        .rank-3  { background-color: #cd7f32 !important; font-weight: bold; }

        /* GPA coloring */
        .gpa-a { color: #006f2e; font-weight: bold; }
        .gpa-b { color: #1890ff; font-weight: bold; }
        .gpa-c { color: #d48000; font-weight: bold; }
        .gpa-f { color: #c0392b; font-weight: bold; }

        /* Summary box */
        .summary-table {
            width: 50%;
            float: right;
            border: 1px solid #1f4e8c;
            margin-top: 12px;
        }
        .summary-table td { padding: 5px 10px; border-bottom: 1px solid #cce; }

        .clearfix::after { content: ""; clear: both; display: table; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>

    {{-- ── HEADER ────────────────────────────────────────────────── --}}
    <table class="header-table">
        <tr>
            <td width="25%" class="text-center">
                <div class="font-moul" style="font-size:12pt;">សកលវិទ្យាល័យ</div>
                <div style="font-size:8pt;">UNIVERSITY NAME</div>
            </td>
            <td width="50%" class="text-center">
                <div class="font-moul" style="font-size:12pt;">ព្រះរាជាណាចក្រកម្ពុជា</div>
                <div class="font-moul" style="font-size:10pt;">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
                <div style="height:6px;"></div>
                <div class="font-moul" style="font-size:13pt; text-decoration:underline;">
                    បញ្ជីពិន្ទុសិស្សសរុប
                </div>
                <div style="font-size:8pt;">(STUDENT SCORE TRANSCRIPT LIST)</div>
            </td>
            <td width="25%"></td>
        </tr>
    </table>

    {{-- ── INFO ROW ───────────────────────────────────────────────── --}}
    <table class="info-table">
        <tr>
            <td width="20%"><strong>ឆ្នាំសិក្សា:</strong></td>
            <td width="30%">{{ $info['year'] }}</td>
            <td width="20%"><strong>សាលា:</strong></td>
            <td width="30%">{{ $info['school_name'] }}</td>
        </tr>
        <tr>
            <td><strong>ថ្ងៃបោះពុម្ព:</strong></td>
            <td>{{ date('d/m/Y') }}</td>
            <td><strong>ចំនួនសិស្ស:</strong></td>
            <td>{{ count($students) }}</td>
        </tr>
    </table>

    {{-- ── SCORE TABLE ─────────────────────────────────────────────── --}}
    <table class="score-table">
        <thead>
            <tr>
                <th width="4%" rowspan="2">ចំណាត់<br>Rank</th>
                <th width="4%" rowspan="2">ល.រ<br>No</th>
                <th width="10%" rowspan="2">អត្តលេខ<br>Code</th>
                <th width="22%" rowspan="2">ឈ្មោះ<br>Name</th>
                <th width="5%"  rowspan="2">ភេទ<br>Sex</th>
                @foreach($subjects as $sub)
                    <th>{{ $sub->name }}</th>
                @endforeach
                <th width="8%" rowspan="2">GPA</th>
            </tr>
            <tr class="sub-header">
                @foreach($subjects as $sub)
                    <th style="font-size:7pt; color:#ddd;">
                        {{ $sub->credit_score ?? 3 }} cr
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($students as $i => $stu)
                @php
                    $rankClass = match($stu['rank']) {
                        1 => 'rank-1',
                        2 => 'rank-2',
                        3 => 'rank-3',
                        default => ''
                    };
                    $gpaClass = match(true) {
                        $stu['gpa'] >= 3.5 => 'gpa-a',
                        $stu['gpa'] >= 3.0 => 'gpa-b',
                        $stu['gpa'] >= 2.0 => 'gpa-c',
                        default           => 'gpa-f',
                    };
                @endphp
                <tr>
                    <td class="text-center {{ $rankClass }}">
                        @if($stu['rank'] === 1) 🥇
                        @elseif($stu['rank'] === 2) 🥈
                        @elseif($stu['rank'] === 3) 🥉
                        @else #{{ $stu['rank'] }}
                        @endif
                    </td>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>{{ $stu['code'] }}</td>
                    <td>
                        <div>{{ $stu['name_latin'] }}</div>
                        <div class="font-moul" style="font-size:8pt;">{{ $stu['name_kh'] }}</div>
                    </td>
                    <td class="text-center">{{ $stu['gender'] }}</td>
                    @foreach($subjects as $sub)
                        @php $g = $stu['grades'][$sub->id] ?? null; @endphp
                        <td class="text-center">
                            @if($g)
                                <div>{{ $g['val'] }}</div>
                                <div style="font-size:7.5pt; color:#1890ff;">{{ $g['grade'] }}</div>
                            @else
                                <span style="color:#bbb;">—</span>
                            @endif
                        </td>
                    @endforeach
                    <td class="text-center {{ $gpaClass }}">{{ number_format($stu['gpa'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 6 + count($subjects) }}" class="text-center">
                        គ្មានទិន្នន័យ (No records found)
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- ── SIGNATURE ────────────────────────────────────────────────── --}}
    <table width="100%" style="margin-top: 40px;">
        <tr>
            <td width="50%"></td>
            <td width="50%" class="text-center">
                <div>រាជធានីភ្នំពេញ, ថ្ងៃទី {{ date('d') }} ខែ {{ date('m') }} ឆ្នាំ {{ date('Y') }}</div>
                <br><br><br><br>
                <div class="font-moul">ប្រធានផ្នែករដ្ឋបាលសិក្សា (REGISTRAR)</div>
            </td>
        </tr>
    </table>

</body>
</html>
