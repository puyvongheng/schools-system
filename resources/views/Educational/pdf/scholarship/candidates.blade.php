<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 15px 20px; }
        body { font-family: 'Khmer OS Battambang', sans-serif; font-size: 10px; color: #000; line-height: 1.5; }
        .moul { font-family: 'Moul', serif; }
        .times { font-family: 'Times New Roman', serif; }
        .text-center { text-align: center; }
        .text-bold { font-weight: bold; }
        .footer-table { width: 100%; border: none; margin-top: 25px; font-size: 11pt; }
        .footer-table td { vertical-align: top; }
    </style>
</head>
<body>
    @include('Educational.pdf.components.header', ['title' => 'បញ្ជីរាយនាមបេក្ខជនអាហារូបករណ៍'])

    @component('Educational.pdf.components.table')
    @slot('thead')
    <tr>
        <th width="5%">ល.រ</th>
        <th width="18%">នាមត្រកូល-នាមខ្លួន</th>
        <th width="18%">Latin Name</th>
        <th width="8%">ភេទ</th>
        <th width="10%">ថ្ងៃកំណើត</th>
        <th width="11%">លេខទូរស័ព្ទ</th>
        <th width="18%">ប្រភេទអាហារូបករណ៍</th>
        <th width="12%">ស្ថានភាព</th>
    </tr>
    @endslot

    @forelse($candidates as $index => $item)
        <tr>
            <td class="text-center times">{{ $index + 1 }}</td>
            <td class="text-bold">{{ $item->last_name }} {{ $item->first_name }}</td>
            <td>{{ $item->latin_last_name }} {{ $item->latin_first_name }}</td>
            <td class="text-center">{{ $item->gender === 'male' ? 'ប្រុស' : ($item->gender === 'female' ? 'ស្រី' : 'ផ្សេង') }}</td>
            <td class="text-center times">{{ $item->dob ? \Carbon\Carbon::parse($item->dob)->format('d/m/Y') : '-' }}</td>
            <td class="text-center times">{{ $item->phone ?? '-' }}</td>
            <td>{{ $item->scholarship?->name }} @if($item->scholarship?->discount_percent)({{ $item->scholarship->discount_percent }}%)@endif</td>
            <td class="text-center">
                @if($item->is_claimed)
                    <span style="color:#16a34a; font-weight:bold;">បានចុះឈ្មោះ</span>
                @else
                    <span style="color:#f59e0b; font-weight:bold;">មិនទាន់</span>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="8" class="text-center" style="padding:15px;">គ្មានទិន្នន័យ</td></tr>
    @endforelse
    @endcomponent

    <table class="footer-table">
        <tr>
            <td width="35%"><div>ចំនួនសរុប៖ <span class="times text-bold">{{ count($candidates) }}</span></div></td>
            <td width="30%" class="text-center">
                <div class="moul" style="font-size:11pt;">បានឃើញ និងឯកភាព</div>
                <div class="moul" style="margin-top:5px;">នាយក</div>
                <div style="margin-top:60px;">.............................................</div>
            </td>
            <td width="35%" class="text-center">
                <div class="times">ធ្វើនៅ..............., ថ្ងៃទី....... ខែ....... ឆ្នាំ២០២...</div>
                <div class="moul" style="margin-top:5px;">អ្នករៀបចំ</div>
                <div style="margin-top:60px;">.............................................</div>
            </td>
        </tr>
    </table>
</body>
</html>
