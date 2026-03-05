<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body { font-family: 'battambang', sans-serif; font-size: 11px; margin: 0; padding: 20px; color: #334155; }
        .header { text-align: center; margin-bottom: 30px; }
        .title { font-family: 'muol', sans-serif; font-size: 16px; color: #1e40af; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #e2e8f0; padding: 12px; text-align: left; }
        th { background: #f8fafc; font-family: 'muol', sans-serif; font-size: 10px; }
        .amount { text-align: right; font-weight: bold; }
        .footer { margin-top: 50px; text-align: center; color: #94a3b8; font-size: 9px; border-top: 1px solid #e2e8f0; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $title }}</div>
        <div>National Meanchey University</div>
        <div style="margin-top: 5px;">Report Date: {{ $date }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th width="200" style="text-align: right;">Amount / Value</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data as $key => $value)
            @if(!in_array($key, ['title', 'date', 'exported_by']))
            <tr>
                <td>{{ ucwords(str_replace('_', ' ', $key)) }}</td>
                <td class="amount">
                    @if(is_numeric($value))
                        ${{ number_format($value, 2) }}
                    @else
                        {{ $value }}
                    @endif
                </td>
            </tr>
            @endif
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Confidential Financial Document
    </div>
</body>
</html>
