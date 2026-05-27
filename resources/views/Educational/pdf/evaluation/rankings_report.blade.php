<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            margin: 15px 20px;
        }

        body {
            font-family: 'Khmer OS Battambang', 'Kantumruy_Pro', sans-serif;
            font-size: 11px;
            color: #000;
            line-height: 1.5;
        }

        .moul { font-family: 'Moul', 'Khmer OS Muol Light', serif; }
        .times { font-family: 'Times New Roman', serif; }

        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .text-blue { color: #000080; }
        .text-red { color: #cc0000; }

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
    </style>
</head>
<body>
    @include('Educational.pdf.components.header', [
        'title' => 'របាយការណ៍ចំណាត់ថ្នាក់គ្រូបង្រៀន',
        'exportedBy' => $exportedBy ?? 'N/A',
        'date' => $date ?? now()->format('d/m/Y')
    ])

    <div class="header-info">
        <table width="100%">
            <tr>
                <td width="33%">ឆ្នាំសិក្សា៖ <span class="text-bold">{{ $academicYear }}</span></td>
                <td width="33%" class="text-center">ឆមាស៖ <span class="text-bold">{{ $semester }}</span></td>
                <td width="33%" class="text-right">មហាវិទ្យាល័យ៖ <span class="text-bold">{{ $faculty }}</span></td>
            </tr>
        </table>
    </div>

    @component('Educational.pdf.components.table')
        @slot('thead')
            <tr>
                <th rowspan="2" width="5%">ល.រ</th>
                <th rowspan="2" width="15%">ឈ្មោះគ្រូបង្រៀន</th>
                <th rowspan="2" width="15%">មុខវិជ្ជា</th>
                <th rowspan="2" width="6%">ជំនាន់ទី</th>
                <th rowspan="2" width="6%">ឆ្នាំទី</th>
                <th rowspan="2" width="8%">ពេលសិក្សា</th>
                <th rowspan="2" width="8%">និស្សិត<br>វាយតម្លៃ</th>
                <th rowspan="2" width="8%">និស្សិត<br>សរុប</th>
                <th colspan="3" width="15%">ពិន្ទុទទួលបាន</th>
                <th rowspan="2" width="8%">និទ្ទេស</th>
                <th rowspan="2" width="6%">ចំណាត់<br>ថ្នាក់</th>
            </tr>
            <tr>
                <th>និស្សិត</th>
                <th>ថ្នាក់ដឹកនាំ</th>
                <th>មធ្យមរួម</th>
            </tr>
        @endslot

        @forelse($teachers as $index => $teacher)
            <tr>
                <td class="text-center times text-bold">{{ $index + 1 }}</td>
                <td class="text-bold">{{ $teacher['name'] }}</td>
                <td class="text-bold" style="font-size: 9px;">{{ $teacher['subject'] }}</td>
                <td class="text-center times">{{ $teacher['generation'] }}</td>
                <td class="text-center times">{{ $teacher['year_level'] }}</td>
                <td class="text-center">{{ $teacher['study_shift'] }}</td>
                <td class="text-center times">{{ $teacher['student_response_count'] }}</td>
                <td class="text-center times">{{ $teacher['student_limit'] }}</td>
                
                <td class="text-center times">{{ number_format($teacher['student_avg'], 2) }}</td>
                <td class="text-center times">{{ number_format($teacher['management_avg'], 2) }}</td>
                <td class="text-center times text-bold text-blue">{{ number_format($teacher['avg_score'], 2) }}</td>
                
                <td class="text-center text-bold" style="color: {{ $teacher['avg_score'] >= 4 ? '#008000' : ($teacher['avg_score'] >= 3 ? '#0000FF' : '#FF0000') }}">
                    {{ $teacher['grade'] }}
                </td>
                <td class="text-center times text-bold">
                    <span class="rank-badge">{{ $teacher['rank'] }}</span>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="13" class="text-center" style="padding: 20px;">
                    គ្មានទិន្នន័យ
                </td>
            </tr>
        @endforelse
    @endcomponent

    <table class="footer-table">
        <tr>
            <td width="35%">
                <div>សរុបគ្រូ៖ <span class="times text-bold">{{ count($teachers) }}</span> នាក់</div>
            </td>
            <td width="30%" class="text-center">
                <div class="moul" style="font-size: 11pt;">បានឃើញ និងឯកភាព</div>
                <div class="moul" style="margin-top: 5px;">នាយក</div>
                <div style="margin-top: 60px;">.............................................</div>
            </td>
            <td width="35%" class="text-center">
                <div class="times">ធ្វើនៅ..............., ថ្ងៃទី....... ខែ....... ឆ្នាំ២០២...</div>
                <div class="moul" style="margin-top: 5px;">អ្នករៀបចំ</div>
                <div style="margin-top: 60px;">.............................................</div>
            </td>
        </tr>
    </table>
</body>
</html>
