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
    @include('Educational.pdf.components.header', ['title' => 'បញ្ជីរាយនាមប្រភេទអាហារូបករណ៍'])
    
    @component('Educational.pdf.components.table')
    @slot('thead')
    <tr>
        <th width="8%">ល.រ</th>
        <th width="35%">ឈ្មោះអាហារូបករណ៍</th>
        <th width="15%">បញ្ចុះតម្លៃ (%)</th>
        <th width="15%">ថ្លៃរដ្ឋបាល ($)</th>
        <th width="12%">ឆមាស</th>
        <th width="15%">ស្ថានភាព</th>
    </tr>
    @endslot

    @forelse($scholarships as $index => $item)
        <tr>
            <td class="text-center times">{{ $index + 1 }}</td>
            <td class="text-bold">{{ $item->name }}</td>
            <td class="text-center times">{{ number_format($item->discount_percent, 0) }}%</td>
            <td class="text-center times">${{ number_format($item->admin_fee, 2) }}</td>
            <td class="text-center times">{{ $item->valid_semesters }}</td>
            <td class="text-center">
                {{ $item->is_active ? 'សកម្ម' : 'មិនសកម្ម' }}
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
                <div>ចំនួនសរុប៖ <span class="times text-bold">{{ count($scholarships) }}</span></div>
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
