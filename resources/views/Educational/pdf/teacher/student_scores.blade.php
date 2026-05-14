<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 12px 18px; }

        body {
            font-family: 'Khmer OS Battambang', 'Kantumruy_Pro', sans-serif;
            font-size: 10px;
            color: #000;
            line-height: 1.4;
        }

        .moul { font-family: 'Moul', 'Khmer OS Muol Light', serif; }
        .times { font-family: 'Times New Roman', serif; }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }

        .meta-table { width: 100%; margin-bottom: 12px; border: none; }
        .meta-table td { padding: 2px 4px; }

        table.score-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        table.score-table th {
            background-color: #003366;
            color: #ffffff;
            padding: 6px 4px;
            text-align: center;
            border: 1px solid #002244;
            font-size: 9px;
        }
        table.score-table td {
            padding: 5px 4px;
            border: 1px solid #ccc;
            text-align: center;
        }
        table.score-table tr:nth-child(even) td {
            background-color: #f5f8ff;
        }

        .footer-table { width: 100%; margin-top: 30px; border: none; }
    </style>
</head>
<body>
    @include('Educational.pdf.components.header', [
        'title' => 'កំណត់ហេតុពិន្ទុសិស្ស (Student Score Report)',
        'exportedBy' => $exportedBy ?? 'N/A',
        'date' => $date ?? now()->format('d/m/Y')
    ])

    {{-- Subject & Class Info --}}
    <table class="meta-table">
        <tr>
            <td width="33%">មុខវិជ្ជា៖ <strong>{{ $subjectName }}</strong></td>
            <td width="33%" class="text-center">ឆ្នាំសិក្សា៖ <strong>{{ $academicYear }}</strong></td>
            <td width="33%" class="text-right">ឆមាស៖ <strong>{{ $semester }}</strong></td>
        </tr>
        <tr>
            <td>ជំនាញ/កម្រិត៖ <strong>{{ $major }}</strong></td>
            <td class="text-center">ជំនាន់: <strong>{{ $generation }}</strong></td>
            <td class="text-right">វេន: <strong>{{ $studyShift }}</strong></td>
        </tr>
    </table>

    {{-- Score Table --}}
    <table class="score-table">
        <thead>
            <tr>
                <th width="5%">ល.រ</th>
                <th width="12%">អត្តលេខ</th>
                <th width="25%">គោត្ត​នាម និង​ នាម</th>
                @foreach($scoreTypes as $type)
                    <th>{{ $type->name }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($students as $index => $student)
                <tr>
                    <td class="text-center times text-bold">{{ $index + 1 }}</td>
                    <td class="text-center times text-bold">{{ $student['code'] }}</td>
                    <td class="text-bold">{{ $student['full_name'] }}</td>
                    @foreach($scoreTypes as $type)
                        <td class="times">
                            {{ isset($student['scores'][$type->id]) ? $student['scores'][$type->id] : '-' }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 3 + count($scoreTypes) }}" class="text-center" style="padding: 20px;">
                        គ្មានទិន្នន័យ
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Footer --}}
    <table class="footer-table">
        <tr>
            <td width="35%">
                <div>សិស្សសរុប៖ <span class="times text-bold">{{ count($students) }}</span> នាក់</div>
            </td>
            <td width="30%" class="text-center">
                <div class="moul" style="font-size: 11pt;">បានឃើញ និងឯកភាព</div>
                <div class="moul" style="margin-top: 4px;">នាយក</div>
                <div style="margin-top: 55px;">.............................................</div>
            </td>
            <td width="35%" class="text-center">
                <div class="times">ធ្វើ​នៅ..............., ថ្ងៃទី​ ...... ខែ​ ...... ឆ្នាំ​ ២០២...</div>
                <div class="moul" style="margin-top: 4px;">គ្រូបង្រៀន</div>
                <div style="margin-top: 55px;">.............................................</div>
            </td>
        </tr>
    </table>
</body>
</html>
