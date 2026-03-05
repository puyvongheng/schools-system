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
        .semester-group { margin-top: 30px; }
        .semester-title { font-family: 'muol'; font-size: 12px; background: #eff6ff; padding: 5px 10px; border-left: 4px solid #2563eb; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 5px; text-align: left; }
        th { background: #f8fafc; font-family: 'muol'; font-size: 9px; }
        .amount { text-align: right; }
        .footer { margin-top: 40px; text-align: center; color: #64748b; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">របាយការណ៍បង់ប្រាក់តាមឆមាស (Payments Grouped by Semester)</div>
        <div style="margin-top: 5px;">Exported on: {{ $date }} | By: {{ $exportedBy }}</div>
    </div>

    @foreach($groupedData as $semesterName => $payments)
    <div class="semester-group">
        <div class="semester-title">{{ $semesterName }}</div>
        <table>
            <thead>
                <tr>
                    <th width="30">Nº</th>
                    <th width="80">ID</th>
                    <th>Name</th>
                    <th width="80" style="text-align: right;">Amount Paid</th>
                    <th width="80" style="text-align: right;">Balance</th>
                    <th width="80">Payment Date</th>
                </tr>
            </thead>
            <tbody>
                @php $semTotal = 0; @endphp
                @foreach($payments as $index => $pay)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $pay->student->code ?? 'N/A' }}</td>
                    <td>{{ $pay->student->userInformation->full_name ?? 'N/A' }}</td>
                    <td class="amount">${{ number_format($pay->amount_paid, 2) }}</td>
                    <td class="amount">${{ number_format($pay->balance, 2) }}</td>
                    <td>{{ \Carbon\Carbon::parse($pay->payment_date)->format('d-M-Y') }}</td>
                </tr>
                @php $semTotal += $pay->amount_paid; @endphp
                @endforeach
                <tr style="background: #fdf2f2; font-weight: bold;">
                    <td colspan="3" style="text-align: right;">សរុបឆមាស (Semester Total):</td>
                    <td class="amount">${{ number_format($semTotal, 2) }}</td>
                    <td colspan="2"></td>
                </tr>
            </tbody>
        </table>
    </div>
    @endforeach

    <div class="footer">
        End of Semester Payment Report
    </div>
</body>
</html>
