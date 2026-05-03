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
    @include('Educational.pdf.components.header', ['title' => 'បញ្ជីរាយនាមចន្លោះពេលសិក្សា'])
    
    @component('Educational.pdf.components.table')
    @slot('thead')
    <tr>
        <th width="10%">ល.រ</th>
        <th width="25%">ថ្ងៃសិក្សា</th>
        <th width="20%">ម៉ោងចាប់ផ្តើម</th>
        <th width="20%">ម៉ោងបញ្ចប់</th>
        <th width="25%">វេនសិក្សា</th>
    </tr>
    @endslot

    @forelse($timeSlots as $index => $item)
        <tr>
            <td class="text-center times">{{ $index + 1 }}</td>
            <td class="text-bold text-center">{{ $item->session_day }}</td>
            <td class="text-center times">{{ substr($item->session_time_start, 0, 5) }}</td>
            <td class="text-center times">{{ substr($item->session_time_end, 0, 5) }}</td>
            <td class="text-center text-bold">{{ $item->shift?->name ?? 'N/A' }}</td>
        </tr>
    @empty
        <tr>
            <td colspan="5" class="text-center" style="padding: 15px;">
                គ្មានទិន្នន័យ
            </td>
        </tr>
    @endforelse
    @endcomponent

    <table class="footer-table">
        <tr>
            <td width="35%">
                <div>ចំនួនសរុប៖ <span class="times text-bold">{{ count($timeSlots) }}</span></div>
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
