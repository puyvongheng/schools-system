<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>បញ្ជីនិស្សិតជំពាក់ប្រាក់</title>
    <style>
        @font-face {
            font-family: 'KhmerOSmuol';
            src: url("{{ public_path('fonts/KHMMOOL.TTF') }}");
        }
        @font-face {
            font-family: 'KhmerOSsiemreap';
            src: url("{{ public_path('fonts/KhmerOSsiemreap.ttf') }}");
        }
        body {
            font-family: 'KhmerOSsiemreap', sans-serif;
            font-size: 11px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .header h1 {
            font-family: 'KhmerOSmuol', sans-serif;
            font-size: 16px;
            margin: 0;
            color: #1e293b;
        }
        .header p {
            margin: 5px 0 0;
            font-size: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 8px 5px;
            text-align: center;
        }
        th {
            background-color: #f1f5f9;
            font-weight: bold;
        }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .footer {
            margin-top: 30px;
            font-size: 10px;
            color: #64748b;
            text-align: right;
        }
        .total-row {
            background-color: #f8fafc;
            font-weight: bold;
        }
        .currency {
            color: #ef4444;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>បញ្ជីនិស្សិតជំពាក់ប្រាក់សរុប (Outstanding Debts Report)</h1>
        <p>កាលបរិច្ឆេទ៖ {{ $date }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th width="5%">ល.រ</th>
                <th width="10%">អត្តលេខ</th>
                <th width="20%">ឈ្មោះនិស្សិត</th>
                <th width="20%">ជំនាញសិក្សា</th>
                <th width="10%">ឆ្នាំសិក្សា</th>
                <th width="8%">ឆ្នាំទី</th>
                <th width="12%">សរុបត្រូវបង់</th>
                <th width="12%">នៅជំពាក់</th>
            </tr>
        </thead>
        <tbody>
            @php $totalBalance = 0; @endphp
            @foreach($students as $index => $student)
                @php $totalBalance += $student->balance; @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $student->code }}</td>
                    <td class="text-left">
                        {{ $student->userInformation->full_name ?? ($student->userInformation->first_name . ' ' . $student->userInformation->last_name) }}
                    </td>
                    <td class="text-left">
                        {{ $student->latestEnrollment->curriculum->majorDegreeLevel->major->name ?? '-' }}
                    </td>
                    <td>{{ $student->latestEnrollment->curriculum->academicYear->name ?? '-' }}</td>
                    <td>{{ $student->latestEnrollment->curriculum->year_level ?? '-' }}</td>
                    <td class="text-right">${{ number_format($student->amount_due, 2) }}</td>
                    <td class="text-right currency">${{ number_format($student->balance, 2) }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="7" class="text-right">សរុបទឹកប្រាក់ជំពាក់ទាំងអស់៖</td>
                <td class="text-right currency">${{ number_format($totalBalance, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        របាយការណ៍បង្កើតដោយ៖ {{ $exportedBy }} នៅថ្ងៃទី {{ $date }} {{ now()->format('H:i') }}
    </div>
</body>
</html>
