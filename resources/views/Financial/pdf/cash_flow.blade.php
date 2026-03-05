<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body { font-family: 'battambang', sans-serif; font-size: 11px; margin: 0; padding: 20px; color: #334155; }
        .header { text-align: center; margin-bottom: 30px; }
        .title { font-family: 'muol', sans-serif; font-size: 18px; color: #1e40af; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        td { padding: 10px; border-bottom: 1px solid #f1f5f9; }
        .amount { text-align: right; font-weight: bold; }
        .inflow { color: #059669; }
        .outflow { color: #dc2626; }
        .total-row { background: #f8fafc; font-weight: bold; font-size: 13px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $title }}</div>
        <div>National Meanchey University</div>
        <div style="margin-top: 5px;">As of: {{ $date }}</div>
    </div>

    <table>
        <tr>
            <td>Cash Inflows (ចំណូលសាច់ប្រាក់)</td>
            <td class="amount inflow">+ ${{ number_format($cashIn, 2) }}</td>
        </tr>
        <tr>
            <td style="padding-left: 20px; color: #64748b;">- Student Tuition Collections</td>
            <td class="amount">${{ number_format($cashIn, 2) }}</td>
        </tr>
        
        <tr>
            <td>Cash Outflows (ចំណាយសាច់ប្រាក់)</td>
            <td class="amount outflow">- ${{ number_format($cashOut, 2) }}</td>
        </tr>
        <tr>
            <td style="padding-left: 20px; color: #64748b;">- Operating Expenses Paid</td>
            <td class="amount">${{ number_format($cashOut, 2) }}</td>
        </tr>

        <tr class="total-row">
            <td>NET INCREASE/DECREASE IN CASH</td>
            <td class="amount" style="color: {{ $balance >= 0 ? '#059669' : '#dc2626' }}">
                ${{ number_format($balance, 2) }}
            </td>
        </tr>
    </table>

    <div style="margin-top: 40px; font-size: 10px; color: #64748b;">
        Note: This statement tracks the movement of cash within the selected period.
    </div>
</body>
</html>
