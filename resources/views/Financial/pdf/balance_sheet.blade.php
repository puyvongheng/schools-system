<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body { font-family: 'battambang', sans-serif; font-size: 11px; margin: 0; padding: 20px; color: #334155; }
        .header { text-align: center; margin-bottom: 30px; }
        .title { font-family: 'muol', sans-serif; font-size: 18px; color: #1e40af; }
        
        .section-header { font-family: 'muol', sans-serif; font-size: 12px; background: #f8fafc; padding: 8px; border-bottom: 2px solid #e2e8f0; margin-top: 20px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        td { padding: 8px; border-bottom: 1px solid #f1f5f9; }
        .amount { text-align: right; font-weight: bold; }
        .total-row { background: #f1f5f9; font-weight: bold; border-top: 2px solid #94a3b8; }
        .balanced-row { background: #ecfdf5; font-size: 13px; font-weight: bold; border-top: 2px solid #10b981; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $title }}</div>
        <div>National Meanchey University</div>
        <div style="margin-top: 5px;">As of: {{ $date }}</div>
    </div>

    <div class="section-header">ASSETS (ទ្រព្យសកម្ម)</div>
    <table>
        @php $totalAssets = 0; @endphp
        @foreach($assets as $asset)
        <tr>
            <td>{{ $asset['name'] }}</td>
            <td class="amount">${{ number_format($asset['amount'], 2) }}</td>
        </tr>
        @php $totalAssets += $asset['amount']; @endphp
        @endforeach
        <tr class="total-row">
            <td>TOTAL ASSETS (សរុបទ្រព្យសកម្ម)</td>
            <td class="amount">${{ number_format($totalAssets, 2) }}</td>
        </tr>
    </table>

    <div class="section-header">LIABILITIES (បំណុល)</div>
    <table>
        @php $totalLiabilities = 0; @endphp
        @foreach($liabilities as $liab)
        <tr>
            <td>{{ $liab['name'] }}</td>
            <td class="amount">${{ number_format($liab['amount'], 2) }}</td>
        </tr>
        @php $totalLiabilities += $liab['amount']; @endphp
        @endforeach
        <tr class="total-row">
            <td>TOTAL LIABILITIES (សរុបបំណុល)</td>
            <td class="amount">${{ number_format($totalLiabilities, 2) }}</td>
        </tr>
    </table>

    <div class="section-header">EQUITY (មូលធន)</div>
    <table>
        @php $totalEquity = 0; @endphp
        @foreach($equity as $eq)
        <tr>
            <td>{{ $eq['name'] }}</td>
            <td class="amount">${{ number_format($eq['amount'], 2) }}</td>
        </tr>
        @php $totalEquity += $eq['amount']; @endphp
        @endforeach
        <tr class="total-row">
            <td>TOTAL EQUITY (សរុបមូលធន)</td>
            <td class="amount">${{ number_format($totalEquity, 2) }}</td>
        </tr>
    </table>

    <div style="margin-top: 30px;"></div>
    <table>
        <tr class="balanced-row">
            <td>TOTAL LIABILITIES & EQUITY (សរុបបំណុល និងមូលធន)</td>
            <td class="amount">${{ number_format($totalLiabilities + $totalEquity, 2) }}</td>
        </tr>
    </table>
</body>
</html>
