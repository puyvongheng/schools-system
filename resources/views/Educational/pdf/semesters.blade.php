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

        .header-table {
            width: 100%;
            border: none;
            margin-bottom: 15px;
        }
        .header-table td { vertical-align: top; }

        .header-center {
            text-align: center;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .data-table th, .data-table td {
            border: 1px solid #000;
            padding: 5px;
            vertical-align: middle;
            font-size: 10pt;
        }

        .data-table th {
            font-family: 'Moul', serif;
            text-align: center;
            background-color: transparent;
        }

        .footer-table {
            width: 100%;
            border: none;
            margin-top: 25px;
            font-size: 11pt;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td width="30%" class="text-blue moul">
                <div style="text-align: center;">សាកលវិទ្យាល័យជាតិមានជ័យ</div>
            </td>
            
            <td width="40%" class="header-center">
                <div class="moul text-blue" style="font-size: 12pt;">ព្រះរាជាណាចក្រកម្ពុជា</div>
                <div class="moul text-blue" style="font-size: 11pt;">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
                
                <div class="moul text-blue" style="font-size: 14pt; margin-top: 15px;">បញ្ជីរាយនាមឆមាស</div>
            </td>

            <td width="30%" class="text-right">
                កាលបរិច្ឆេទ: <span class="times">{{ $date }}</span><br>
                អ្នកបញ្ជូន: <span class="moul">{{ $exportedBy }}</span>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th width="5%">ល.រ</th>
                <th width="20%">ឆមាស</th>
                <th width="25%">ឆ្នាំសិក្សា</th>
                <th width="20%">ថ្ងៃចាប់ផ្ដើម</th>
                <th width="20%">ថ្ងៃបញ្ចប់</th>
                <th width="10%">ស្ថានភាព</th>
            </tr>
        </thead>
        <tbody>
            @forelse($semesters as $index => $semester)
            <tr>
                <td class="text-center times text-bold">{{ $index + 1 }}</td>
                <td class="text-bold">{{ $semester->name }}</td>
                <td class="text-center">{{ $semester->academicYear->name ?? '-' }}</td>
                <td class="text-center times">{{ $semester->start_date ? $semester->start_date->format('d/m/Y') : '-' }}</td>
                <td class="text-center times">{{ $semester->end_date ? $semester->end_date->format('d/m/Y') : '-' }}</td>
                <td class="text-center">
                    {{ $semester->status ? 'សកម្ម' : 'មិនសកម្ម' }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-center">គ្មានទិន្នន័យ</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
