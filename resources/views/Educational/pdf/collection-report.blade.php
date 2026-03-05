<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        @font-face { font-family: 'battambang'; src: url('{{ public_path("fonts/KhmerOSbattambang.ttf") }}'); }
        @font-face { font-family: 'muol'; src: url('{{ public_path("fonts/KHMMOOL.TTF") }}'); }
        body { font-family: 'battambang'; font-size: 11px; margin: 0; padding: 20px; }
        .header { text-align: center; margin-bottom: 30px; }
        .title { font-family: 'muol'; font-size: 18px; color: #1e40af; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #cbd5e1; padding: 10px; text-align: left; }
        th { background: #f8fafc; font-family: 'muol'; font-size: 10px; }
        .amount { text-align: right; font-weight: bold; }
        .footer { margin-top: 50px; text-align: center; color: #64748b; font-size: 10px; }
        .total-row { background: #eff6ff; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">របាយការណ៍សរុបការប្រមូលប្រាក់ ({{ ucfirst($mode) }} Collection Report)</div>
        <div style="margin-top: 5px;">កាលបរិច្ឆេទចេញរបាយការណ៍: {{ $date }} | រៀបចំដោយ: {{ $exportedBy }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>កាលបរិច្ឆេទ/រយៈពេល (Period)</th>
                <th style="text-align: center;">ចំនួនប្រតិបត្តិការ (TX Count)</th>
                <th style="text-align: right;">ទឹកប្រាក់សរុប (Total Collected)</th>
            </tr>
        </thead>
        <tbody>
            @php $totalAmount = 0; $totalCount = 0; @endphp
            @foreach($data as $row)
            <tr>
                <td>{{ $row->period }}</td>
                <td style="text-align: center;">{{ $row->transaction_count }}</td>
                <td class="amount">${{ number_format($row->total_collected, 2) }}</td>
            </tr>
            @php 
                $totalAmount += $row->total_collected; 
                $totalCount += $row->transaction_count;
            @endphp
            @endforeach
            <tr class="total-row">
                <td>សរុបរួម (GRAND TOTAL)</td>
                <td style="text-align: center;">{{ $totalCount }}</td>
                <td class="amount">${{ number_format($totalAmount, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        របាយការណ៍នេះត្រូវបានបង្កើតឡើងដោយស្វ័យប្រវត្តិពីប្រព័ន្ធគ្រប់គ្រងការសិក្សា។
    </div>
</body>
</html>
