<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 12px 18px; }
        body {
            font-family: 'battambang', sans-serif;
            font-size: 10px; color: #000; line-height: 1.4;
        }
        .moul  { font-family: 'muol', 'Moul', serif; }
        .times { font-family: 'Times New Roman', serif; }
        .text-center { text-align: center; }
        .text-right  { text-align: right; }
        .text-bold   { font-weight: bold; }

        h3.section { font-family: 'muol', serif; font-size: 12pt; margin: 18px 0 6px; color: #003366; }

        table.rank-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.rank-table th {
            background-color: #003366; color: #fff;
            padding: 5px 4px; text-align: center;
            border: 1px solid #002244; font-size: 9px;
        }
        table.rank-table td { padding: 5px 4px; border: 1px solid #ccc; }
        table.rank-table tr:nth-child(even) td { background-color: #f5f8ff; }

        .badge {
            display: inline-block; width: 20px; height: 20px; border-radius: 50%;
            text-align: center; line-height: 20px; font-weight: bold;
            font-size: 9px; font-family: 'Times New Roman', serif;
        }
        .badge-1 { background: #FFD700; color: #000; }
        .badge-2 { background: #C0C0C0; color: #000; }
        .badge-3 { background: #CD7F32; color: #fff; }
        .badge-n { background: #e2e8f0; color: #555; }
    </style>
</head>
<body>
    @include('Educational.pdf.components.header', [
        'title'      => 'ចំណាត់ថ្នាក់និស្សិតឆ្នើម (Top Student Rankings)',
        'exportedBy' => $exportedBy ?? 'N/A',
        'date'       => $date ?? now()->format('d/m/Y')
    ])

    <table width="100%" style="margin-bottom: 12px; border: none;">
        <tr>
            <td>ឆ្នាំសិក្សា៖ <strong>{{ $academicYear }}</strong></td>
            <td class="text-center">ឆមាស៖ <strong>{{ $semester }}</strong></td>
            <td class="text-right">ថ្ងៃបោះពុម្ព៖ <strong class="times">{{ $date }}</strong></td>
        </tr>
    </table>

    {{-- ── Section 1: Top Attendance ── --}}
    <h3 class="section">១. ចំណាត់ថ្នាក់ចូលរៀន (Top Attendance)</h3>
    <table class="rank-table">
        <thead>
            <tr>
                <th width="6%">ចំណាត់</th>
                <th width="12%">អត្តលេខ</th>
                <th width="30%">គោត្ត​នាម និង​ នាម</th>
                <th width="14%">ថ្ងៃសរុប</th>
                <th width="14%">ចូលរៀន</th>
                <th width="24%">អត្រាចូលរៀន (%)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($topAttendance as $i => $s)
                <tr>
                    <td class="text-center">
                        <span class="badge {{ $i < 3 ? 'badge-'.($i+1) : 'badge-n' }}">{{ $i + 1 }}</span>
                    </td>
                    <td class="text-center times text-bold">{{ $s->code }}</td>
                    <td class="text-bold">{{ $s->userInformation?->full_name }}</td>
                    <td class="text-center times">{{ $s->total_sessions }}</td>
                    <td class="text-center times">{{ $s->present_count }}</td>
                    <td class="text-center times text-bold" style="color: {{ $s->attendance_rate >= 90 ? '#008000' : ($s->attendance_rate >= 75 ? '#FF8C00' : '#CC0000') }}">
                        {{ number_format($s->attendance_rate, 1) }}%
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center" style="padding:15px;">គ្មានទិន្នន័យ</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- ── Section 2: Top Scores ── --}}
    <h3 class="section">២. ចំណាត់ថ្នាក់ពិន្ទុ (Top Scores)</h3>
    <table class="rank-table">
        <thead>
            <tr>
                <th width="6%">ចំណាត់</th>
                <th width="13%">អត្តលេខ</th>
                <th width="45%">គោត្ត​នាម និង​ នាម</th>
                <th width="36%">ពិន្ទុជាមធ្យម</th>
            </tr>
        </thead>
        <tbody>
            @forelse($topScores as $i => $s)
                <tr>
                    <td class="text-center">
                        <span class="badge {{ $i < 3 ? 'badge-'.($i+1) : 'badge-n' }}">{{ $i + 1 }}</span>
                    </td>
                    <td class="text-center times text-bold">{{ $s->code }}</td>
                    <td class="text-bold">{{ $s->userInformation?->full_name }}</td>
                    <td class="text-center times text-bold" style="color: {{ $s->average_score >= 80 ? '#008000' : ($s->average_score >= 60 ? '#FF8C00' : '#CC0000') }}">
                        {{ number_format($s->average_score, 2) }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center" style="padding:15px;">គ្មានទិន្នន័យ</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- Footer --}}
    <table width="100%" style="margin-top: 30px; border: none;">
        <tr>
            <td width="35%"></td>
            <td width="30%" class="text-center">
                <div class="moul" style="font-size: 11pt;">បានឃើញ និងឯកភាព</div>
                <div class="moul" style="margin-top: 4px;">នាយក</div>
                <div style="margin-top: 55px;">.............................................</div>
            </td>
            <td width="35%" class="text-center">
                <div class="times">ធ្វើ​នៅ..............., ថ្ងៃទី​ ...... ខែ​ ...... ឆ្នាំ​ ២០២...</div>
                <div class="moul" style="margin-top: 4px;">អ្នករៀបចំ</div>
                <div style="margin-top: 55px;">.............................................</div>
            </td>
        </tr>
    </table>
</body>
</html>
