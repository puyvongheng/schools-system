<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        @font-face { font-family: 'battambang'; src: url('{{ public_path("fonts/KhmerOSbattambang.ttf") }}'); }
        @font-face { font-family: 'muol'; src: url('{{ public_path("fonts/KHMMOOL.TTF") }}'); }
        body { font-family: 'battambang'; font-size: 10px; margin: 0; padding: 20px; }
        .header { text-align: center; margin-bottom: 25px; }
        .title { font-family: 'muol'; font-size: 16px; color: #1e40af; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 4px; text-align: left; }
        th { background: #f8fafc; font-family: 'muol'; font-size: 9px; }
        .amount { text-align: right; }
        .status { text-align: center; font-weight: bold; text-transform: uppercase; }
        .footer { margin-top: 40px; text-align: right; color: #64748b; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">របាយការណ៍ស្ថានភាពការបង់ប្រាក់សិស្ស (Student Payment Status: {{ strtoupper($status) }})</div>
        <div style="margin-top: 5px;">គិតត្រឹមថ្ងៃទី: {{ $date }} | អ្នកនាំចេញ: {{ $exportedBy }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th width="30">Nº</th>
                <th width="80">អត្តលេខ ID</th>
                <th>ឈ្មោះសិស្ស (Student Name)</th>
                <th>ជំនាញ (Major)</th>
                <th width="80" style="text-align: right;">ថ្លៃសិក្សា (Fee)</th>
                <th width="80" style="text-align: right;">បានបង់ (Paid)</th>
                <th width="80" style="text-align: right;">នៅខ្វះ (Balance)</th>
                <th width="60">ស្ថានភាព</th>
            </tr>
        </thead>
        <tbody>
            @foreach($payments as $index => $pay)
            <tr>
                <td style="text-align: center;">{{ $index + 1 }}</td>
                <td>{{ $pay->student->code ?? 'N/A' }}</td>
                <td>{{ $pay->student->userInformation->full_name ?? 'N/A' }}</td>
                <td>{{ $pay->major->name ?? 'N/A' }}</td>
                <td class="amount">${{ number_format($pay->amount_due, 2) }}</td>
                <td class="amount">${{ number_format($pay->amount_paid, 2) }}</td>
                <td class="amount" style="color: {{ $pay->balance > 0 ? 'red' : 'black' }}">${{ number_format($pay->balance, 2) }}</td>
                <td class="status">
                    @if($pay->payment_status == 'paid') <span style="color: green;">គ្រប់</span>
                    @elseif($pay->payment_status == 'partial') <span style="color: orange;">ខ្វះខ្លះ</span>
                    @else <span style="color: red;">មិនទាន់បង់</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Generated on: {{ now()->format('Y-m-d H:i:s') }}
    </div>
</body>
</html>
