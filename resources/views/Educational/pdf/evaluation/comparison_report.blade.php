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
        'title' => 'របាយការណ៍ប្រៀបធៀបតាមមហាវិទ្យាល័យ',
        'exportedBy' => $exportedBy ?? 'N/A',
        'date' => $date ?? now()->format('d/m/Y')
    ])

    <div class="header-info">
        <table width="100%">
            <tr>
                <td width="50%">ឆ្នាំសិក្សា៖ <span class="text-bold">{{ $academicYear }}</span></td>
                <td width="50%" class="text-right">ឆមាស៖ <span class="text-bold">{{ $semester }}</span></td>
            </tr>
        </table>
    </div>

    @component('Educational.pdf.components.table')
        @slot('thead')
            <tr>
                <th width="10%">ល.រ</th>
                <th width="40%">មហាវិទ្យាល័យ</th>
                <th width="15%">មតិវាយតម្លៃ</th>
                <th width="15%">ពិន្ទុសរុប</th>
                <th width="20%">មធ្យមភាគ</th>
            </tr>
        @endslot

        @forelse($faculties as $index => $faculty)
            <tr>
                <td class="text-center times text-bold">{{ $index + 1 }}</td>
                <td class="text-bold">{{ $faculty->name }}</td>
                <td class="text-center times">{{ $faculty->response_count }}</td>
                <td class="text-center times">{{ number_format($faculty->total_points, 0) }}</td>
                <td class="text-center times text-bold" style="font-size: 12px; color: {{ $faculty->avg_score >= 4 ? '#008000' : ($faculty->avg_score >= 3 ? '#0000FF' : '#FF0000') }}">
                    {{ number_format($faculty->avg_score, 2) }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="text-center" style="padding: 20px;">
                    គ្មានទិន្នន័យ
                </td>
            </tr>
        @endforelse
    @endcomponent

    <table class="footer-table">
        <tr>
            <td width="35%">
                <div>សរុបមហាវិទ្យាល័យ៖ <span class="times text-bold">{{ count($faculties) }}</span></div>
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
