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
            line-height: 1.5;
        }

        .moul {
            font-family: 'Moul', 'Khmer OS Muol Light', serif;
        }

        .times {
            font-family: 'Times New Roman', serif;
        }

        .text-center {
            text-align: center;
        }

        .text-bold {
            font-weight: bold;
        }

        .footer-table {
            width: 100%;
            border: none;
            margin-top: 25px;
            font-size: 11pt;
        }

        .footer-table td {
            vertical-align: top;
        }
    </style>
</head>

<body>
    @include('Educational.pdf.components.header', ['title' => 'បញ្ជីរាយនាមមុខវិជ្ជា'])
    
    @component('Educational.pdf.components.table')
    @slot('thead')
    <tr>
        <th width="5%">ល.រ</th>
        <th width="10%">កូដ</th>
        <th width="25%">ឈ្មោះមុខវិជ្ជា</th>
        <th width="20%">ជំនាញ/មហាវិទ្យាល័យ</th>
        <th width="25%">គ្រូបង្រៀន</th>
        <th width="15%">ថ្ងៃបង្កើត</th>
    </tr>
    @endslot

    @forelse($subjects as $index => $subject)
        <tr>
            <td class="text-center times">{{ $index + 1 }}</td>
            <td class="text-center times text-bold">{{ $subject->code ?? '-' }}</td>
            <td class="text-bold">{{ $subject->name }}</td>
            <td>
                {{ $subject->major?->name ?? 'N/A' }}<br>
                <small style="color: #666;">{{ $subject->major?->department?->faculty?->name ?? '' }}</small>
            </td>
            <td>
                @if($subject->teachers && $subject->teachers->count() > 0)
                    @foreach($subject->teachers as $teacher)
                        <div>• {{ $teacher->userInformation?->full_name ?? $teacher->userInformation?->first_name }}</div>
                    @endforeach
                @else
                    <span style="color: #ccc; font-style: italic;">មិនទាន់ចាត់តាំង</span>
                @endif
            </td>
            <td class="text-center times">
                {{ $subject->created_at ? \Carbon\Carbon::parse($subject->created_at)->format('d/m/Y') : '-' }}
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="6" class="text-center" style="padding: 15px;">
                គ្មានទិន្នន័យ
            </td>
        </tr>
    @endforelse
    @endcomponent

    <table class="footer-table">
        <tr>
            <td width="35%">
                <div>ចំនួនមុខវិជ្ជាសរុប៖ <span class="times text-bold">{{ count($subjects) }}</span></div>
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
