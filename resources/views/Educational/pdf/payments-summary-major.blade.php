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
        body { font-family: 'battambang'; font-size: 11px; margin: 0; padding: 20px; }
        .header { text-align: center; margin-bottom: 30px; }
        .title { font-family: 'muol'; font-size: 18px; color: #1e40af; }
        
        .major-section { margin-bottom: 30px; page-break-inside: avoid; }
        .major-title { font-family: 'muol'; font-size: 12px; background: #eff6ff; padding: 5px 10px; border-left: 4px solid #2563eb; margin-bottom: 10px; }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f8fafc; font-family: 'muol'; font-size: 9px; }
        
        .totals-table { width: 300px; margin-left: auto; margin-top: 20px; }
        .totals-table td { border: none; padding: 4px; }
        .label { font-family: 'muol'; font-size: 9px; }
        .value { text-align: right; font-weight: bold; }
        
        .footer { margin-top: 50px; font-size: 10px; text-align: center; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">របាយការណ៍សង្ខេបការបង់ប្រាក់តាមជំនាញ (Payment Summary by Major)</div>
        <div>កាលបរិច្ឆេទ: {{ $date }} | អ្នករៀបចំ: {{ $exportedBy }}</div>
    </div>

    @foreach($majors as $major)
        @php $group = $groupedData[$major->id] ?? collect(); @endphp
        @if($group->count() > 0)
            <div class="major-section">
                <div class="major-title">ជំនាញ: {{ $major->name }} ({{ $group->count() }} នាក់)</div>
                <table>
                    <thead>
                        <tr>
                            <th width="30">ល.រ</th>
                            <th width="80">កូដសិស្ស</th>
                            <th>ឈ្មោះសិស្ស</th>
                            <th width="80">តម្លៃសិក្សា</th>
                            <th width="80">បានបង់</th>
                            <th width="80">នៅខ្វះ</th>
                            <th>ស្ថានភាព</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($group as $index => $p)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $p->student->code }}</td>
                                <td>{{ $p->student->userInformation->full_name }}</td>
                                <td>${{ number_format($p->amount_due, 2) }}</td>
                                <td>${{ number_format($p->amount_paid, 2) }}</td>
                                <td>${{ number_format($p->balance, 2) }}</td>
                                <td>{{ strtoupper($p->payment_status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background: #f1f5f9; font-weight: bold;">
                            <td colspan="3" style="text-align: right;">បញ្ចូលសរុបជំនាញ:</td>
                            <td>${{ number_format($group->sum('amount_due'), 2) }}</td>
                            <td>${{ number_format($group->sum('amount_paid'), 2) }}</td>
                            <td>${{ number_format($group->sum('balance'), 2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    @endforeach

    <hr>
    <table class="totals-table">
        <tr>
            <td class="label">សរុបតម្លៃសិក្សារួម:</td>
            <td class="value" style="color: #2563eb;">${{ number_format($summary['total_due'], 2) }}</td>
        </tr>
        <tr>
            <td class="label">សរុបបានបង់រួម:</td>
            <td class="value" style="color: #16a34a;">${{ number_format($summary['total_paid'], 2) }}</td>
        </tr>
        <tr>
            <td class="label">សរុបនៅខ្វះរួម:</td>
            <td class="value" style="color: #dc2626;">${{ number_format($summary['total_balance'], 2) }}</td>
        </tr>
    </table>

    <div class="footer">
        --- បញ្ចប់របាយការណ៍ ---
    </div>
</body>
</html>
