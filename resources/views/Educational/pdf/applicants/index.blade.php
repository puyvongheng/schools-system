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
            font-size: 9px;
            color: #000;
            line-height: 1.4;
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
            margin-top: 20px;
            font-size: 10pt;
        }

        .footer-table td {
            vertical-align: top;
        }

        .status-verified { color: green; }
        .status-pending { color: orange; }
        .status-rejected { color: red; }
    </style>
</head>

<body>
    @include('Educational.pdf.components.header', ['title' => 'បញ្ជីឈ្មោះអ្នកចុះឈ្មោះ (Applicants)'])
    
    @component('Educational.pdf.components.table')
    @slot('thead')
    <tr>
        <th width="5%">ល.រ</th>
        <th width="10%">លេខកូដ</th>
        <th width="15%">គោត្តនាម-នាម</th>
        <th width="15%">ឈ្មោះឡាតាំង</th>
        <th width="8%">ភេទ</th>
        <th width="10%">លេខទូរស័ព្ទ</th>
        <th width="20%">ជំនាញ/កម្រិត</th>
        <th width="10%">វេនសិក្សា</th>
        <th width="7%">ស្ថានភាព</th>
    </tr>
    @endslot

    @forelse($applicants as $index => $item)
        <tr>
            <td class="text-center times">{{ $index + 1 }}</td>
            <td class="text-center times text-bold">{{ $item->app_no }}</td>
            <td>{{ $item->last_name }} {{ $item->first_name }}</td>
            <td class="times" style="text-transform: uppercase;">{{ $item->latin_last_name }} {{ $item->latin_first_name }}</td>
            <td class="text-center">{{ $item->gender === 'male' ? 'ប្រុស' : 'ស្រី' }}</td>
            <td class="text-center times">{{ $item->phone }}</td>
            <td>
                {{ $item->majorDegreeLevel?->major?->name }} 
                ({{ $item->majorDegreeLevel?->degreeLevel?->name }})
            </td>
            <td class="text-center">{{ $item->shift?->name }}</td>
            <td class="text-center text-bold">
                @if($item->status === 'verified')
                    <span class="status-verified">ផ្ទៀងផ្ទាត់រួច</span>
                @elseif($item->status === 'pending')
                    <span class="status-pending">រង់ចាំ</span>
                @elseif($item->status === 'rejected')
                    <span class="status-rejected">បដិសេធ</span>
                @else
                    {{ $item->status }}
                @endif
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
                <div>ចំនួនសរុប៖ <span class="times text-bold">{{ count($applicants) }}</span> នាក់</div>
            </td>
            <td width="30%" class="text-center">
                <div class="moul" style="font-size: 10pt;">បានឃើញ និងឯកភាព</div>
                <div class="moul" style="margin-top: 5px;">នាយក</div>
                <div style="margin-top: 50px;">.............................................</div>
            </td>
            <td width="35%" class="text-center">
                <div class="times">ធ្វើនៅ..............., ថ្ងៃទី....... ខែ....... ឆ្នាំ២០២...</div>
                <div class="moul" style="margin-top: 5px;">អ្នករៀបចំ</div>
                <div style="margin-top: 50px;">.............................................</div>
            </td>
        </tr>
    </table>
</body>

</html>
