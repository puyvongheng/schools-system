<!DOCTYPE html>
<html lang="km">

<head>
    <meta charset="UTF-8">
    <style>
        .moul {
            font-family: 'Moul', 'Khmer OS Muol Light', serif;
        }


        .text-bold {
            font-weight: bold;
        }

        .text-blue {
            color: #000080;
        }

        .text-red {
            color: #cc0000;
        }

        .header-info {
            margin-bottom: 20px;
            font-size: 10px;
        }

        .footer-table {
            width: 100%;
            margin-top: 40px;
            border: none;
        }

        .rank-badge {
            display: inline-block;
            width: 25px;
            height: 25px;
            line-height: 25px;
            border-radius: 50%;
            background: #f0f0f0;
            font-weight: bold;
        }

        .align-center {
            text-align: center !important;
        }

        .valign-middle {
            vertical-align: middle !important;
        }
    </style>
</head>

<body>
    @include('Educational.pdf.components.header', [
        'title' => 'របាយការណ៍ចំណាត់ថ្នាក់គ្រូបង្រៀន',
        'exportedBy' => $exportedBy ?? 'N/A',
        'date' => $date ?? now()->format('d/m/Y'),
    ])

    @if ($faculty)
        <div class="moul text-blue align-center" style="font-size: 14pt; margin-top: 15px;">

            មហាវិទ្យាល័យ៖ <span class="text-bold">{{ $faculty }}</span>
        </div>
    @endif

    <div class="moul text-blue align-center" style="font-size: 14pt; margin-top: 15px;">
        ឆ្នាំសិក្សា៖{{ $academicYear }} ឆមាស៖ {{ $semester }}
    </div>



    @component('Educational.pdf.components.table')
        @slot('thead')
            <tr>
                <th rowspan="2" style="width: 40px;" class="align-center valign-middle">ល.រ</th>
                <th rowspan="2" style="width: 150px;" class="align-center valign-middle">ឈ្មោះគ្រូបង្រៀន</th>
                <th rowspan="2" class="align-center valign-middle">មុខវិជ្ជា</th>
                <th rowspan="2" style="width: 70px;" class="align-center valign-middle">ជំនាន់ទី</th>
                <th rowspan="2" style="width: 50px;" class="align-center valign-middle">ឆ្នាំទី</th>
                <th rowspan="2" style="width: 70px;" class="align-center valign-middle">ពេលសិក្សា</th>

                <th colspan="2" style="width: 130px;" class="align-center valign-middle">និស្សិត</th>

                <th colspan="2" style="width: 130px;" class="align-center valign-middle">ថ្នាក់ដឹកនាំ</th>

                <th colspan="3" style="width: 180px;" class="align-center valign-middle">ពិន្ទុទទួលបាន</th>

                <th rowspan="2" style="width: 65px;" class="align-center valign-middle">និទ្ទេស</th>
                <th rowspan="2" style="width: 60px;" class="align-center valign-middle">ចំណាត់<br>ថ្នាក់</th>
            </tr>

            <tr>
                <th class="align-center valign-middle">ឆ្លើយតប</th>
                <th class="align-center valign-middle">សរុប</th>

                <th class="align-center valign-middle">វាយតម្លៃ</th>
                <th class="align-center valign-middle">សរុប</th>

                <th class="align-center valign-middle">និស្សិត</th>
                <th class="align-center valign-middle">ថ្នាក់ដឹកនាំ</th>
                <th class="align-center valign-middle">មធ្យមរួម</th>
            </tr>
        @endslot

        @forelse($teachers as $index => $teacher)
            <tr>
                <td class="align-center valign-middle times">{{ $index + 1 }}</td>
                <td class="align-left valign-middle text-bold">{{ $teacher['name'] }}</td>
                <td class="align-left valign-middle ">{{ $teacher['subject'] }}
                </td>
                <td class="align-center valign-middle times">{{ $teacher['generation'] }}</td>
                <td class="align-center valign-middle times">{{ $teacher['year_level'] }}</td>
                <td class="align-center valign-middle">{{ $teacher['study_shift'] }}</td>

                <td class="align-center valign-middle times">{{ $teacher['student_response_count'] }}</td>
                <td class="align-center valign-middle times">{{ $teacher['student_limit'] }}</td>
                <td class="align-center valign-middle times">{{ $teacher['management_response_count'] }}</td>
                <td class="align-center valign-middle times">{{ $teacher['management_limit'] }}</td>

                <td class="align-center valign-middle times">{{ number_format($teacher['student_avg'], 2) }}</td>
                <td class="align-center valign-middle times">{{ number_format($teacher['management_avg'], 2) }}</td>
                <td class="align-center valign-middle times text-bold text-blue">
                    {{ number_format($teacher['avg_score'], 2) }}</td>

                <td class="align-center valign-middle text-bold"
                    style="color: {{ $teacher['avg_score'] >= 4 ? '#008000' : ($teacher['avg_score'] >= 3 ? '#0000FF' : '#FF0000') }}">
                    {{ $teacher['grade'] }}
                </td>
                <td class="align-center ">
                    {{ $teacher['rank'] }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="15" class="align-center valign-middle" style="padding: 20px;">
                    គ្មានទិន្នន័យ
                </td>
            </tr>
        @endforelse
    @endcomponent

    <table class="footer-table">
        <tr>

            <td width="50%" class="align-center">
                <div class="moul" style="font-size: 11pt;">បានឃើញ និងឯកភាព</div>
                <div class="moul" style="margin-top: 5px;">នាយក</div>
                <div style="margin-top: 60px;">.............................................</div>
            </td>
            <td width="50%" class="align-center">
                <div class="times">ធ្វើនៅ..............., ថ្ងៃទី....... ខែ....... ឆ្នាំ២០២...</div>
                <div class="moul" style="margin-top: 5px;">អ្នករៀបចំ</div>
                <div style="margin-top: 60px;">.............................................</div>
            </td>
        </tr>
    </table>
</body>

</html>
