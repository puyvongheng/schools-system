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
    @include('Educational.pdf.components.header', ['title' => 'បញ្ជីរាយនាមមហាវិទ្យាល័យ'])
    
    @component('Educational.pdf.components.table')
    @slot('thead')
    <tr>
        <th width="10%">ល.រ</th>
        <th width="50%">ឈ្មោះមហាវិទ្យាល័យ</th>
        <th width="20%">ចំនួនដេប៉ាតឺម៉ង់</th>
        <th width="20%">ថ្ងៃបង្កើត</th>
    </tr>
    @endslot

    @forelse($faculties as $index => $faculty)
        <tr>
            <td class="text-center times">{{ $index + 1 }}</td>
            <td class="text-bold">{{ $faculty->name }}</td>
            <td class="text-center times">{{ $faculty->departments->count() }}</td>
            <td class="text-center times">
                {{ $faculty->created_at ? \Carbon\Carbon::parse($faculty->created_at)->format('d/m/Y') : '-' }}
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="4" class="text-center" style="padding: 15px;">
                គ្មានទិន្នន័យ
            </td>
        </tr>
    @endforelse
    @endcomponent

    <table class="footer-table">
        <tr>
            <td width="35%">
                <div>ចំនួនសរុប៖ <span class="times text-bold">{{ count($faculties) }}</span></div>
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
