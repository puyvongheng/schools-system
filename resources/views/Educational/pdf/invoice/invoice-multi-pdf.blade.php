<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 20px 40px; }
    body {
        font-family: 'Battambang', sans-serif;
        font-size: 12px;
        line-height: 1.8;
        color: #1a1a1a;
    }
    .muol { font-family: 'muol', sans-serif; }
    .bold { font-weight: bold; }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .text-primary { color: #0056b3; }
    .w-100 { width: 100%; }
    
    /* Header Styles */
    .nation-header { margin-bottom: 10px; line-height: 1.5; }
    .brand-section { border-bottom: 2px solid #0056b3; padding-bottom: 10px; margin-bottom: 20px; }

    /* Container for Student & Academic Info */
    .info-container {
        border: 1px solid #0056b3;
        border-radius: 5px;
        margin-bottom: 20px;
        background-color: #fcfdfe;
    }
    .info-title {
        background-color: #0056b3;
        color: white;
        padding: 5px 15px;
        font-family: 'muol';
        font-size: 11px;
    }
    .info-content { padding: 10px; }
    .dotted-underline { border-bottom: 1px dotted #888; padding: 0 5px; font-weight: bold; }

    /* Table Styles */
    .styled-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }
    .styled-table thead tr { background-color: #0056b3; color: white; }
    .styled-table th { padding: 8px; font-family: 'muol'; font-size: 11px; border: 1px solid #0056b3; }
    .styled-table td { padding: 10px; border: 1px solid #ccc; text-align: center; }

    .summary-box {
        border: 1px solid #0056b3;
        padding: 10px;
        background-color: #e6f7ff;
        margin-top: 15px;
    }
</style>
</head>

<body>

    <div class="nation-header text-center">
        <div class="muol" style="font-size: 16px;">ព្រះរាជាណាចក្រកម្ពុជា</div>
        <div class="muol" style="font-size: 14px;">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
        <div style="font-family: tacteng; font-size: 30px; color: #D4AF37; margin-top: -10px;">3</div>
    </div>

    <table class="w-100 brand-section">
        <tr>
            <td width="60%">
                <table>
                    <tr>
                        <td><img src="{{ public_path('logo.png') }}" width="70"></td>
                        <td style="padding-left: 10px;">
                            <div class="muol text-primary" style="font-size: 16px;">សាកលវិទ្យាល័យជាតិមានជ័យ</div>
                            <div style="font-size: 11px;">NATIONAL UNIVERSITY OF MEANCHEY</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td width="40%" class="text-right">
                <div class="muol" style="font-size: 18px; color: #0056b3;">វិក្កយបត្របង់ប្រាក់</div>
                <div style="font-size: 11px; font-style: italic;">កាលបរិច្ឆេទ៖ {{ date('d / m / Y') }}</div>
            </td>
        </tr>
    </table>

    <div class="info-container">
        <div class="info-title">ព័ត៌មានបេក្ខជន និងការសិក្សា / CANDIDATE INFO</div>
        <div class="info-content">
            <table width="100%">
                <tr>
                    <td width="60%">
                        ឈ្មោះសិស្ស៖ <span class="muol dotted-underline">{{ $student->userInformation->full_name_kh ?? '................' }}</span>
                        ភេទ៖ <span class="dotted-underline">{{ $student->userInformation->gender ?? '....' }}</span>
                    </td>
                    <td width="40%" class="text-right">
                        លេខសម្គាល់៖ <span class="bold text-primary">{{ $student->code ?? 'N/A' }}</span>
                    </td>
                </tr>
                <tr style="margin-top: 5px;">
                    <td colspan="2">
                        កម្រិតសិក្សា៖ <span class="dotted-underline">{{ $payments->first()->enrollment?->curriculum?->majorDegreeLevel?->degreeLevel?->name ?? '........' }}</span>
                        ជំនាញ៖ <span class="dotted-underline">{{ $payments->first()->enrollment?->curriculum?->majorDegreeLevel?->major?->name ?? '........' }}</span>
                        ឆ្នាំសិក្សា៖ <span class="dotted-underline">{{ $payments->first()->enrollment?->curriculum?->academicYear?->name ?? '........' }}</span>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <table class="styled-table">
        <thead>
            <tr>
                <th>ល.រ</th>
                <th>កាលបរិច្ឆេទ</th>
                <th>បរិយាយ</th>
                <th>តម្លៃត្រូវបង់</th>
                <th>បានបង់</th>
                <th>នៅសល់</th>
            </tr>
        </thead>
        <tbody>
            @php $total_paid = 0; $last_balance = 0; @endphp
            @foreach ($payments as $index => $p)
                @php 
                    $total_paid += $p->amount_paid; 
                    $last_balance = $p->balance;
                @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ \Carbon\Carbon::parse($p->payment_date)->format('d/m/Y') }}</td>
                    <td style="text-align: left;">
                        <span class="bold">បង់ថ្លៃសិក្សា</span><br>
                        <small class="text-primary">{{ $p->transaction_ref ?? '-' }}</small>
                    </td>
                    <td class="text-right">${{ number_format($p->amount_due, 2) }}</td>
                    <td class="text-right bold text-primary">${{ number_format($p->amount_paid, 2) }}</td>
                    <td class="text-right" style="color: #dc3545;">${{ number_format($p->balance, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table width="100%">
        <tr>
            <td width="60%" style="vertical-align: top; padding-top: 15px;">
                <div style="font-size: 11px; line-height: 1.6;">
                    <span class="muol" style="text-decoration: underline;">សម្គាល់៖</span><br>
                    - សូមរក្សាវិក្កយបត្រនេះទុក ដើម្បីផ្ទៀងផ្ទាត់នៅពេលចាំបាច់។<br>
                    - បង្កើតដោយ៖ <span class="bold">{{ Auth::user()->name ?? 'ប្រព័ន្ធគ្រប់គ្រង' }}</span> នៅថ្ងៃទី {{ now()->format('d/m/Y H:i') }}
                </div>
            </td>
            <td width="40%">
                <div class="summary-box">
                    <table width="100%">
                        <tr>
                            <td>បានបង់សរុប៖</td>
                            <td class="text-right bold" style="font-size: 14px;">${{ number_format($total_paid, 2) }}</td>
                        </tr>
                        <tr>
                            <td>ប្រាក់នៅសល់៖</td>
                            <td class="text-right bold" style="color: #dc3545;">${{ number_format($last_balance, 2) }}</td>
                        </tr>
                        <tr>
                            <td colspan="2" class="text-center muol" style="border-top: 1px solid #0056b3; padding-top: 5px; margin-top: 5px;">សូមអរគុណ!</td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <table class="w-100" style="margin-top: 60px;">
        <tr>
            <td width="40%">
                <div class="muol">បេឡាករ</div>
                <div style="font-size: 11px; font-style: italic;">(ហត្ថលេខា និងឈ្មោះ)</div>
                <div style="margin-top: 70px;">..................................</div>
            </td>
            

        <td width="20%">
    <div class="text-center">
        @if($student && $student->code)
            {{-- ប្រើ Tag barcode ជាមួយ type="QR" --}}
            <barcode code="{{ url('/verify-invoice/'.$student->code) }}" type="QR" size="1.2" error="M" />
            <div style="font-size: 9px; margin-top: 5px;">ស្កេនដើម្បីផ្ទៀងផ្ទាត់</div>
        @else
            <div style="font-size: 9px; color: red;">មិនមានទិន្នន័យ</div>
        @endif
    </div>
</td>


            <td width="40%">
                <div class="muol">សាមីខ្លួន / សិស្ស</div>
                <div style="font-size: 11px; font-style: italic;">(ហត្ថលេខា និងឈ្មោះ)</div>
                <div style="margin-top: 70px;">..................................</div>
            </td>
        </tr>
    </table>

</body>
</html>
