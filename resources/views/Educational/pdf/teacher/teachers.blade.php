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

    </style>
</head>
<body>
    @include('Educational.pdf.components.header', [
        'title' => 'បញ្ជីរាយនាមគ្រូបង្រៀន',
        'exportedBy' => $exportedBy ?? 'N/A',
        'date' => $date ?? now()->format('d/m/Y')
    ])

    @component('Educational.pdf.components.table')
        @slot('thead')
            <tr>
                <th width="5%">ល.រ</th>
                <th width="12%">អត្តលេខ</th>
                <th width="18%">គោត្តនាម និង នាម</th>
                <th width="8%">ភេទ</th>
                <th width="12%">ថ្ងៃខែឆ្នាំកំណើត</th>
                <th width="15%">តួនាទី</th>
                <th width="15%">លេខទូរស័ព្ទ</th>
                <th width="15%">មុខវិជ្ជាបង្រៀន</th>
            </tr>
        @endslot

        @forelse($teachers as $index => $teacher)
            <tr>
                <td class="text-center times text-bold">{{ $index + 1 }}</td>
                <td class="text-center times text-bold">{{ $teacher->code }}</td>
                <td class="text-bold">
                    {{ $teacher->userInformation->last_name ?? '' }} 
                    {{ $teacher->userInformation->first_name ?? '' }}
                </td>
                <td class="text-center">
                    @php $g = $teacher->userInformation->gender ?? null; @endphp
                    @if($g === 'male')
                        ប្រុស
                    @elseif($g === 'female')
                        ស្រី
                    @else
                        -
                    @endif
                </td>
                <td class="text-center times">
                    {{ $teacher->userInformation->dob ? \Carbon\Carbon::parse($teacher->userInformation->dob)->format('d/m/Y') : '-' }}
                </td>
                <td class="text-center">
                    {{ ucfirst(str_replace('_', ' ', $teacher->position instanceof \UnitEnum ? $teacher->position->value : $teacher->position)) }}
                </td>
                <td class="text-center times">
                    {{ $teacher->userInformation->phone ?? '-' }}
                </td>
                <td>
                    @foreach($teacher->subjects as $subject)
                        <span style="font-size: 8pt;">- {{ $subject->name }}</span><br>
                    @endforeach
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="text-center" style="padding: 15px;">
                    គ្មានទិន្នន័យ
                </td>
            </tr>
        @endforelse
    @endcomponent

    <table class="footer-table">
        <tr>
            <td width="35%">
                <div>ចំនួនគ្រូសរុប៖ <span class="times text-bold">{{ count($teachers) }}</span> នាក់</div>
                <div>ស្រី៖ <span class="times text-bold">{{ collect($teachers)->filter(function($t) { return ($t->userInformation->gender ?? '') === 'female'; })->count() }}</span> នាក់</div>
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
