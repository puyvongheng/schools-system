<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <title>Academic Summaries Report</title>

    <style>
        body {
            font-family: battambang, sans-serif;
            font-size: 10pt;
        }

        table {
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #000;
            padding: 4px;
        }

        .text-center { text-align: center; }
        .text-bold { font-weight: bold; }
        .text-red { color: #dc2626; }
        .text-blue { color: #003a8c; }

        .moul { font-family: moul, serif; }
        .times { font-family: 'Times New Roman', serif; }

        /* Replace broken vertical-text */
        .rotate-text {
            transform: rotate(-90deg);
            white-space: nowrap;
            font-size: 8pt;
        }
    </style>
</head>

<body>

    {{-- HEADER --}}
    @include('Educational.pdf.components.header', [
        'title' => 'របាយការណ៍សង្ខេបពិន្ទុសិក្សា',
        'date' => $date,
        'exportedBy' => $exportedBy
    ])

    {{-- META --}}
    @include('Educational.pdf.components.meta', [
        'left' => 'ឆ្នាំសិក្សា៖ <b>' . ($academicYear->name ?? 'ទាំងអស់') . '</b>',
        'right' => 'ឆមាស៖ <b>' . (count($summaries) > 0 ? ($summaries[0]->period->name ?? 'ទាំងអស់') : '—') . '</b>'
    ])

    {{-- TABLE --}}
    <table width="100%" cellpadding="4" cellspacing="0" style="font-size: 9pt;">

        {{-- HEADER --}}
        <tr>
            <th width="35" rowspan="2">ល.រ</th>
            <th width="70" rowspan="2">ចំណាត់<br>ថ្នាក់</th>
            <th width="70" rowspan="2">អត្តលេខ</th>
            <th rowspan="2">គោត្តនាម-នាម</th>
            <th colspan="{{ $subjects->count() }}">មុខវិជ្ជា</th>
            <th width="50" rowspan="2">ពិន្ទុ<br>សរុប</th>
            <th width="45" rowspan="2">មធ្យម<br>ភាគ</th>
            <th width="35" rowspan="2">GPA</th>
            <th width="35" rowspan="2">និទ្ទេស</th>
            <th width="50" rowspan="2">លទ្ធផល</th>
        </tr>

        {{-- SUBJECT HEADER --}}
        <tr>
            @foreach($subjects as $sub)
                <th style="height: 100px; vertical-align: bottom; text-align: center;">
                    <div class="rotate-text moul">
                        {{ $sub->name }}
                    </div>
                </th>
            @endforeach
        </tr>

        {{-- DATA --}}
        @foreach($summaries as $index => $row)
            @php
                $stSubSummaries = $subjectSummaries->get($row->student_enrollment_id, collect());
            @endphp

            <tr style="page-break-inside: avoid;">
                <td class="text-center">{{ $index + 1 }}</td>
                <td class="text-center text-bold">{{ $row->rank ?? '-' }}</td>
                <td class="text-center">{{ $row->studentEnrollment->student->code ?? '-' }}</td>

                <td>
                    <div class="moul" style="font-size: 9pt;">
                        {{ $row->studentEnrollment->student->userInformation->full_name }}
                    </div>
                    <div class="times" style="font-size: 8pt;">
                        {{ $row->studentEnrollment->student->userInformation->full_latin_name }}
                    </div>
                </td>

                @foreach($subjects as $sub)
                    @php
                        $score = $stSubSummaries->firstWhere('subject_id', $sub->id);
                    @endphp

                    <td class="text-center">
                        {{ $score ? number_format($score->average, 2) : '-' }}
                    </td>
                @endforeach

                <td class="text-center text-bold">
                    {{ number_format($row->total_score, 2) }}
                </td>

                <td class="text-center text-bold">
                    {{ number_format($row->average, 2) }}
                </td>

                <td class="text-center text-bold text-blue">
                    {{ number_format($row->gpa, 2) }}
                </td>

                <td class="text-center text-bold">
                    @if($row->grade == 'F' || $row->grade == 'E')
                        <span class="text-red">{{ $row->grade }}</span>
                    @else
                        {{ $row->grade }}
                    @endif
                </td>

                <td class="text-center text-bold">
                    @if($row->average >= 50)
                        <span style="color: green;">ជាប់</span>
                    @else
                        <span class="text-red">ធ្លាក់</span>
                    @endif
                </td>
            </tr>
        @endforeach

    </table>

</body>
</html>
