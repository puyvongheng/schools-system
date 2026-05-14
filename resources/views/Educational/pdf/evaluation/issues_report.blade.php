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
        'title' => 'របាយការណ៍បញ្ហា និងមតិកែលម្អ (Evaluation Issues Report)',
        'exportedBy' => $exportedBy ?? 'N/A',
        'date' => $date ?? now()->format('d/m/Y')
    ])

    @component('Educational.pdf.components.table')
        @slot('thead')
            <tr>
                <th width="5%">ល.រ</th>
                <th width="12%">កាលបរិច្ឆេទ</th>
                <th width="15%">អ្នករាយការណ៍</th>
                <th width="18%">ចំណងជើង</th>
                <th width="10%">ប្រភេទ</th>
                <th width="10%">អាទិភាព</th>
                <th width="10%">ស្ថានភាព</th>
                <th width="20%">កំណត់ចំណាំដោះស្រាយ</th>
            </tr>
        @endslot

        @forelse($reports as $index => $item)
            <tr>
                <td class="text-center times text-bold">{{ $index + 1 }}</td>
                <td class="text-center times">{{ $item->created_at->format('d/m/Y') }}</td>
                <td>
                    <div class="text-bold">{{ $item->user->userInformation->full_name ?? ($item->user->email ?? 'Anonymous') }}</div>
                </td>
                <td class="text-bold">{{ $item->title }}</td>
                <td class="text-center">{{ $item->category }}</td>
                <td class="text-center">
                    <span style="color: {{ $item->priority === 'high' ? '#FF0000' : ($item->priority === 'medium' ? '#FFA500' : '#008000') }}">
                        {{ ucfirst($item->priority) }}
                    </span>
                </td>
                <td class="text-center">
                    <span style="color: {{ $item->status === 'resolved' ? '#008000' : ($item->status === 'in_progress' ? '#0000FF' : '#666') }}">
                        {{ ucfirst(str_replace('_', ' ', $item->status)) }}
                    </span>
                </td>
                <td>{{ $item->resolution_note ?? '-' }}</td>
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
                <div>សរុបរាយការណ៍៖ <span class="times text-bold">{{ count($reports) }}</span></div>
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
