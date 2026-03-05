<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        @font-face { font-family: 'battambang'; src: url('{{ public_path("fonts/KhmerOSbattambang.ttf") }}'); }
        @font-face { font-family: 'muol'; src: url('{{ public_path("fonts/KHMMOOL.TTF") }}'); }
        body { font-family: 'battambang'; font-size: 10px; margin: 0; padding: 20px; }
        .header { text-align: center; margin-bottom: 25px; }
        .title { font-family: 'muol'; font-size: 16px; color: #dc2626; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 4px; text-align: left; }
        th { background: #fef2f2; font-family: 'muol'; font-size: 9px; color: #991b1b; }
        .amount { text-align: right; }
        .days-late { color: #dc2626; font-weight: bold; text-align: center; }
        .footer { margin-top: 40px; text-align: right; color: #64748b; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">របាយការណ៍សិស្សផុតកំណត់បង់ប្រាក់ (Overdue Payments Report)</div>
        <div style="margin-top: 5px; color: #666;">បញ្ជីសិស្សដែលនៅខ្វះសមតុល្យ និងហួសកាលបរិច្ឆេទកំណត់</div>
        <div style="margin-top: 5px;">គិតត្រឹមថ្ងៃទី: {{ $date }} | អ្នកនាំចេញ: {{ $exportedBy }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th width="30">Nº</th>
                <th width="80">ID</th>
                <th>Name</th>
                <th>Major</th>
                <th width="80">Due Date</th>
                <th width="80" style="text-align: right;">Total Fee</th>
                <th width="80" style="text-align: right;">Balance</th>
                <th width="70">Late (Days)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($payments as $index => $pay)
            @php 
                $due = \Carbon\Carbon::parse($pay->date_due);
                $late = $due->diffInDays(now());
            @endphp
            <tr>
                <td style="text-align: center;">{{ $index + 1 }}</td>
                <td>{{ $pay->student->code ?? 'N/A' }}</td>
                <td>{{ $pay->student->userInformation->full_name ?? 'N/A' }}</td>
                <td>{{ $pay->major->name ?? 'N/A' }}</td>
                <td style="text-align: center;">{{ $due->format('d-M-Y') }}</td>
                <td class="amount">${{ number_format($pay->amount_due, 2) }}</td>
                <td class="amount" style="color: red; font-weight: bold;">${{ number_format($pay->balance, 2) }}</td>
                <td class="days-late">{{ $late }} ថ្ងៃ</td>
            </tr>
            @endforeach
            @if($payments->isEmpty())
            <tr>
                <td colspan="8" style="text-align: center; padding: 20px; color: #059669; font-weight: bold;">ពុំមានសិស្សដែលផុតកំណត់បង់ប្រាក់ឡើយ។ (No overdue payments)</td>
            </tr>
            @endif
        </tbody>
    </table>

    <div class="footer">
        Generated on: {{ now()->format('Y-m-d H:i:s') }}
    </div>
</body>
</html>
