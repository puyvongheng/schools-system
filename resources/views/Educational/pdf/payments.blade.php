<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        @font-face {
            font-family: 'battambang';
            src: url('{{ public_path("fonts/KhmerOSbattambang.ttf") }}');
        }
        @font-face {
            font-family: 'muol';
            src: url('{{ public_path("fonts/KHMMOOL.TTF") }}');
        }
        body {
            font-family: 'battambang', sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .title {
            font-family: 'muol', sans-serif;
            font-size: 18px;
            color: #1e40af;
            margin-bottom: 5px;
        }
        .subtitle {
            font-size: 14px;
            color: #666;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f3f4f6;
            font-family: 'muol', sans-serif;
            font-size: 11px;
        }
        .footer {
            margin-top: 20px;
            font-size: 10px;
            color: #777;
            text-align: right;
        }
        .summary-box {
            margin-top: 20px;
            padding: 10px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            display: inline-block;
            min-width: 300px;
        }
        .summary-item {
            margin-bottom: 5px;
        }
        .summary-label {
            font-family: 'muol', sans-serif;
            font-size: 10px;
        }
        .status-paid { color: #059669; font-weight: bold; }
        .status-partial { color: #d97706; font-weight: bold; }
        .status-unpaid { color: #dc2626; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">របាយការណ៍បង់ប្រាក់របស់សិស្ស (Student Payments Report)</div>
        <div class="subtitle">កាលបរិច្ឆេទ: {{ $date }} | អ្នកទាញយក: {{ $exportedBy }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th width="40">ល.រ</th>
                <th width="80">កូដសិស្ស</th>
                <th>ឈ្មោះសិស្ស</th>
                <th>ជំនាញ</th>
                <th width="90">កាលបរិច្ឆេទ</th>
                <th width="80">តម្លៃសិក្សា</th>
                <th width="80">បានបង់</th>
                <th width="80">នៅខ្វះ</th>
                <th width="70">ស្ថានភាព</th>
            </tr>
        </thead>
        <tbody>
            @foreach($payments as $index => $payment)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $payment->student->code ?? '-' }}</td>
                    <td>{{ $payment->student->userInformation->full_name ?? '-' }}</td>
                    <td>{{ $payment->major->name ?? '-' }}</td>
                    <td>{{ $payment->payment_date ? $payment->payment_date->format('d/m/Y') : '-' }}</td>
                    <td>${{ number_format($payment->amount_due, 2) }}</td>
                    <td>${{ number_format($payment->amount_paid, 2) }}</td>
                    <td>${{ number_format($payment->balance, 2) }}</td>
                    <td class="status-{{ $payment->payment_status }}">
                        {{ strtoupper($payment->payment_status) }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary-box">
        <div class="summary-item">
            <span class="summary-label">សរុបតម្លៃសិក្សា (Total Due):</span> 
            <span style="color: #2563eb; font-weight: bold;">${{ number_format($summary['total_due'], 2) }}</span>
        </div>
        <div class="summary-item">
            <span class="summary-label">សរុបបានបង់ (Total Paid):</span> 
            <span style="color: #16a34a; font-weight: bold;">${{ number_format($summary['total_paid'], 2) }}</span>
        </div>
        <div class="summary-item">
            <span class="summary-label">សរុបនៅខ្វះ (Total Balance):</span> 
            <span style="color: #dc2626; font-weight: bold;">${{ number_format($summary['total_balance'], 2) }}</span>
        </div>
    </div>

    <div class="footer">
        ឯកសារនេះត្រូវបានបង្កើតឡើងដោយស្វ័យប្រវត្តិពីប្រព័ន្ធគ្រប់គ្រងសាលា។
    </div>
</body>
</html>
