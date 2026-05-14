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
            font-size: 10px;
            color: #000;
            line-height: 1.4;
        }

        .moul { font-family: 'Moul', 'Khmer OS Muol Light', serif; }
        .times { font-family: 'Times New Roman', serif; }

        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .text-blue { color: #000080; }
        .text-red { color: #cc0000; }

        .footer-table {
            width: 100%;
            margin-top: 30px;
            border: none;
        }
    </style>
</head>
<body>
    @include('Educational.pdf.components.header', [
        'title' => 'បញ្ជីរាយនាមទម្រង់វាយតម្លៃ',
        'exportedBy' => $exportedBy ?? 'N/A',
        'date' => $date ?? now()->format('d/m/Y')
    ])

    @component('Educational.pdf.components.table')
        @slot('thead')
            <tr>
                <th width="5%">ល.រ</th>
                <th width="25%">ចំណងជើងទម្រង់</th>
                <th width="15%">មហាវិទ្យាល័យ / ជំនាញ</th>
                <th width="8%">ឆ្នាំ / ឆមាស</th>
                <th width="10%">វេនសិក្សា</th>
                <th width="15%">គ្រូបង្រៀន</th>
                <th width="7%">សំណួរ</th>
                <th width="7%">វាយតម្លៃ</th>
                <th width="8%">មធ្យមភាគ</th>
            </tr>
        @endslot

        @forelse($forms as $index => $form)
            <tr>
                <td class="text-center times text-bold">{{ $index + 1 }}</td>
                <td class="text-bold">{{ $form->title }}</td>
                <td>
                    <div class="text-blue text-bold" style="font-size: 9px;">
                        {{ $form->majorDegreeLevel->major->department->faculty->name ?? '-' }}
                    </div>
                    <div>{{ $form->majorDegreeLevel->major->name ?? '-' }}</div>
                    <div style="font-size: 8px; color: #666 italic;">({{ $form->majorDegreeLevel->degreeLevel->name ?? '-' }})</div>
                </td>
                <td class="text-center">
                    <div>ឆ្នាំទី {{ $form->year_level ?? '-' }}</div>
                    <div class="times">ឆមាស {{ $form->semester->name ?? '-' }}</div>
                </td>
                <td class="text-center">
                    {{ $form->studyShift->name ?? '-' }}
                </td>
                <td>
                    @foreach($form->teachers as $teacher)
                        <div style="font-size: 9px;">- {{ $teacher->userInformation->full_name ?? $teacher->code }}</div>
                    @endforeach
                </td>
                <td class="text-center times">{{ $form->criteria_count }}</td>
                <td class="text-center times">{{ $form->evaluations_count }}</td>
                <td class="text-center times text-bold" style="color: {{ $form->all_scores_avg_score >= 4 ? '#008000' : ($form->all_scores_avg_score >= 3 ? '#0000FF' : '#FF0000') }}">
                    {{ number_format($form->all_scores_avg_score ?? 0, 2) }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9" class="text-center" style="padding: 15px;">
                    គ្មានទិន្នន័យ
                </td>
            </tr>
        @endforelse
    @endcomponent

    <table class="footer-table">
        <tr>
            <td width="35%">
                <div>សរុបទម្រង់៖ <span class="times text-bold">{{ count($forms) }}</span> ទម្រង់</div>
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
