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
    </style>
</head>
<body>
    @include('Educational.pdf.components.header', [
        'title' => 'របាយការណ៍លទ្ធផលវាយតម្លៃគ្រូ បង្រៀន',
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
                <th width="5%">ល.រ</th>
                <th width="10%">អត្តលេខ</th>
                <th width="25%">គោត្តនាម និង នាម</th>
                <th width="8%">ភេទ</th>
                <th width="12%">មតិវាយតម្លៃ</th>
                <th width="12%">ពិន្ទុសរុប</th>
                <th width="13%">មធ្យមភាគ</th>
                <th width="15%">និទ្ទេស</th>
            </tr>
        @endslot

        @forelse($teachers as $index => $teacher)
            <tr>
                <td class="text-center times text-bold">{{ $index + 1 }}</td>
                <td class="text-center times text-bold">{{ $teacher['code'] }}</td>
                <td class="text-bold">{{ $teacher['name'] }}</td>
                <td class="text-center">
                    @if($teacher['gender'] === 'male') ប្រុស @elseif($teacher['gender'] === 'female') ស្រី @else - @endif
                </td>
                <td class="text-center times">{{ $teacher['response_count'] }}</td>
                <td class="text-center times">{{ number_format($teacher['total_score'], 0) }}</td>
                <td class="text-center times text-bold">{{ number_format($teacher['avg_score'], 2) }}</td>
                <td class="text-center text-bold" style="color: {{ $teacher['avg_score'] >= 4 ? '#008000' : ($teacher['avg_score'] >= 3 ? '#0000FF' : '#FF0000') }}">
                    {{ $teacher['grade'] }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="text-center" style="padding: 20px;">
                    គ្មានទិន្នន័យ
                </td>
            </tr>
        @endforelse
    @endcomponent

    <table class="footer-table">
        <tr>
            <td width="35%">
                <div>សរុបគ្រូ៖ <span class="times text-bold">{{ count($teachers) }}</span> នាក់</div>
                <div style="margin-top: 5px;">មធ្យមភាគរួម៖ <span class="times text-bold">{{ count($teachers) > 0 ? number_format(collect($teachers)->avg('avg_score'), 2) : '0.00' }}</span></div>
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
