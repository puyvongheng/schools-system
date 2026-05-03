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
    @include('Educational.pdf.components.header', ['title' => 'បញ្ជីរាយនាមការស្នើសុំអាហារូបករណ៍'])

    @component('Educational.pdf.components.table')
    @slot('thead')
    <tr>
        <th width="5%">ល.រ</th>
        <th width="25%">និស្សិត</th>
        <th width="10%">កូដ</th>
        <th width="20%">ប្រភេទអាហារូបករណ៍</th>
        <th width="10%">បញ្ចុះ</th>
        <th width="12%">ស្ថានភាព</th>
        <th width="18%">Verified By</th>
    </tr>
    @endslot

    @forelse($claims as $index => $item)
        <tr>
            <td class="text-center times">{{ $index + 1 }}</td>
            <td class="text-bold">
                {{ $item->student?->user_information?->first_name ?? '' }}
                {{ $item->student?->user_information?->last_name ?? '' }}
            </td>
            <td class="text-center times">{{ $item->student?->code }}</td>
            <td>{{ $item->scholarship?->name }}</td>
            <td class="text-center times">{{ $item->scholarship?->discount_percent }}%</td>
            <td class="text-center">
                @php
                    $colors = ['pending' => '#f59e0b', 'active' => '#16a34a', 'revoked' => '#dc2626', 'expired' => '#6b7280'];
                    $c = $colors[$item->status] ?? '#000';
                @endphp
                <span style="color: {{ $c }}; font-weight: bold;">{{ strtoupper($item->status) }}</span>
            </td>
            <td class="text-center">
                {{ $item->verifier?->name ?? '-' }}
                @if($item->verified_at)
                    <br><span class="times" style="font-size:9px;">{{ \Carbon\Carbon::parse($item->verified_at)->format('d/m/Y') }}</span>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-center" style="padding:15px;">គ្មានទិន្នន័យ</td></tr>
    @endforelse
    @endcomponent

    <table class="footer-table">
        <tr>
            <td width="35%"><div>ចំនួនសរុប៖ <span class="times text-bold">{{ count($claims) }}</span></div></td>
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
