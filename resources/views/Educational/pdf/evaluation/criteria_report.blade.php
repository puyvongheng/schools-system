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

        .header-info {
            margin-bottom: 20px;
            font-size: 10px;
        }

        .footer-table {
            width: 100%;
            margin-top: 40px;
            border: none;
        }
    </style>
</head>
<body>
    @include('Educational.pdf.components.header', [
        'title' => 'បញ្ជីលក្ខណវិនិច្ឆ័យវាយតម្លៃ (Evaluation Criteria)',
        'exportedBy' => $exportedBy ?? 'N/A',
        'date' => $date ?? now()->format('d/m/Y')
    ])

    <div class="header-info">
        <table width="100%">
            <tr>
                <td width="100%">គំរូវាយតម្លៃ៖ <span class="text-bold">{{ $categoryName }}</span></td>
            </tr>
        </table>
    </div>

    @component('Educational.pdf.components.table')
        @slot('thead')
            <tr>
                <th width="8%">ល.រ</th>
                <th width="12%">កូដ</th>
                <th width="50%">សំណួរវាយតម្លៃ</th>
                <th width="20%">ផ្នែក/គំរូ</th>
                <th width="10%">ស្ថានភាព</th>
            </tr>
        @endslot

        @forelse($criteria as $index => $item)
            <tr>
                <td class="text-center times text-bold">{{ $index + 1 }}</td>
                <td class="text-center times text-bold">{{ $item->code }}</td>
                <td>{{ $item->question }}</td>
                <td class="text-center">{{ $item->category->name ?? 'N/A' }}</td>
                <td class="text-center">
                    <span style="color: {{ $item->is_active ? '#008000' : '#FF0000' }}">
                        {{ $item->is_active ? 'សកម្ម' : 'មិនសកម្ម' }}
                    </span>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="text-center" style="padding: 20px;">
                    គ្មានទិន្នន័យ
                </td>
            </tr>
        @endforelse
    @endcomponent

    <table class="footer-table">
        <tr>
            <td width="35%">
                <div>សរុបលក្ខណវិនិច្ឆ័យ៖ <span class="times text-bold">{{ count($criteria) }}</span></div>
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
