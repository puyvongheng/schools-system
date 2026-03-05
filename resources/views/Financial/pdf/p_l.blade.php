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
        .sub-label { padding-left: 20px; color: #64748b; }
        
        .total-row { background: #eff6ff; font-weight: bold; }
        .profit-row { background: #ecfdf5; font-size: 14px; font-weight: bold; color: #065f46; border-top: 2px solid #10b981; }
        
        .footer { margin-top: 50px; text-align: center; color: #94a3b8; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $title }}</div>
        <div>សាកលវិទ្យាល័យជាតិមានជ័យ | National Meanchey University</div>
        <div style="margin-top: 5px;">Period: {{ $date_range }} | Exported on: {{ $date }}</div>
    </div>

    <div class="section-header">REVENUE (ចំណូល)</div>
    <table>
        <tr>
            <td class="sub-label">Student Payments & Tuitions (ចំណូលពីការបង់ប្រាក់សិស្ស)</td>
            <td class="amount">${{ number_format($revenue, 2) }}</td>
        </tr>
        <tr class="total-row">
            <td>TOTAL REVENUE (សរុបចំណូល)</td>
            <td class="amount">${{ number_format($revenue, 2) }}</td>
        </tr>
    </table>

    <div class="section-header">OPERATING EXPENSES (ចំណាយប្រតិបត្តិការ)</div>
    <table>
        @foreach($expenses as $exp)
        <tr>
            <td class="sub-label">{{ $exp->category->name ?? 'Uncategorized' }}</td>
            <td class="amount">(${{ number_format($exp->total, 2) }})</td>
        </tr>
        @endforeach
        
        @if($expenses->isEmpty())
        <tr>
            <td class="sub-label">No expenses recorded.</td>
            <td class="amount">($0.00)</td>
        </tr>
        @endif

        <tr class="total-row">
            <td>TOTAL EXPENSES (សរុបចំណាយ)</td>
            <td class="amount">(${{ number_format($total_expense, 2) }})</td>
        </tr>
    </table>

    <div style="margin-top: 30px;"></div>
    <table>
        <tr class="profit-row">
            <td>NET PROFIT / LOSS (ប្រាក់ចំណេញ/ខាត សុទ្ធ)</td>
            <td class="amount">${{ number_format($net_profit, 2) }}</td>
        </tr>
    </table>

    <div class="footer">
        This is a system-generated report. Exported by: {{ $exported_by }}
    </div>
</body>
</html>
