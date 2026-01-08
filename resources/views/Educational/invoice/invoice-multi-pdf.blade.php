<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<style>
    @page {
        margin: 20px 30px;
    }

    body {
        font-family: 'Battambang', sans-serif;
        font-size: 11px;
        line-height: 1.4;
        color: #333;
    }

    /* Typography Utilities */
    .muol { font-family: 'Moul', sans-serif; }
    .bold { font-weight: bold; }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .text-uppercase { text-transform: uppercase; }
    .text-primary { color: #0056b3; } /* University Blue */
    .text-muted { color: #6c757d; }
    
    /* Layout Utilities */
    .w-100 { width: 100%; }
    .w-50 { width: 50%; }
    .mb-1 { margin-bottom: 5px; }
    .mb-2 { margin-bottom: 10px; }
    .mt-2 { margin-top: 10px; }
    .mt-4 { margin-top: 20px; }
    
    /* Header Section */
    .header-nation {
        line-height: 1.6;
        margin-bottom: 20px;
    }

    .brand-section {
        border-bottom: 2px solid #0056b3;
        padding-bottom: 10px;
        margin-bottom: 20px;
    }

    /* Info Cards (Student & Academic) */
    .info-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin-bottom: 20px;
    }
    .info-box {
        background-color: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 5px;
        padding: 10px;
        vertical-align: top;
    }
    .info-label {
        color: #6c757d;
        font-size: 10px;
        margin-bottom: 2px;
    }
    .info-value {
        font-size: 12px;
        font-weight: bold;
        color: #000;
        margin-bottom: 8px;
    }

    /* Main Data Table */
    .styled-table {
        width: 100%;
        border-collapse: collapse;
        margin: 25px 0;
        font-size: 11px;

    }
    .styled-table thead tr {
        background-color: #0056b3;
        color: #ffffff;
    }
    .styled-table th, .styled-table td {
        padding: 10px 12px;
        border-bottom: 1px solid #dddddd;
    }
    .styled-table tbody tr:nth-of-type(even) {
        background-color: #f3f3f3;
    }
    .styled-table tbody tr:last-of-type {
        border-bottom: 2px solid #0056b3;
    }

    /* Summary Section */
    .summary-section {
        width: 100%;
        margin-top: 10px;
    }
    .total-box {
        background-color: #e6f7ff;
        padding: 10px;
        border-radius: 4px;
        border: 1px solid #b3e0ff;
    }
    .grand-total {
        font-size: 14px;
        color: #0056b3;
        font-weight: bold;
        border-top: 1px solid #b3e0ff;
        padding-top: 5px;
        margin-top: 5px;
    }

    /* Footer */
    .footer {
        margin-top: 40px;
        font-size: 10px;
        color: #888;
        border-top: 1px solid #eee;
        padding-top: 10px;
    }

    /* Helper for Barcode alignment */
    .barcode-container {
        margin-top: 5px;
    }
</style>
</head>

<body>

    <div class="header-nation text-center">
        <div class="muol" style="font-size:14px; color: #0056b3;">ព្រះរាជាណាចក្រកម្ពុជា</div>
        <div class="muol" style="font-size:13px;">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
        <div style="font-family: tacteng; font-size: 36px; color: #D4AF37; line-height: 0.5;">3</div>
    </div>

    <table class="w-100 brand-section">
        <tr>
            <td width="60%" style="vertical-align: bottom;">
                <table>
                    <tr>
                        <td><img src="{{ public_path('logo.png') }}" width="65" style="margin-right: 10px;"></td>
                        <td>
                            <div class="muol text-primary" style="font-size:16px;">សាកលវិទ្យាល័យជាតិមានជ័យ</div>
                            <div style="font-size: 10px; color: #555;">National University of Meanchey</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td width="40%" class="text-right" style="vertical-align: bottom;">
                <div class="muol" style="font-size: 16px; margin-bottom: 5px;">វិក្កយបត្របង់ប្រាក់</div>
                <div class="text-uppercase" style="font-size: 10px; letter-spacing: 1px; color: #777;">Transaction History Report</div>
            </td>
        </tr>
    </table>

    @php
        $reg = $payments->first()->register ?? null;
    @endphp

    <table class="info-table">
        <tr>
            <td width="48%" class="info-box">
                <div style="border-bottom: 1px solid #ddd; margin-bottom: 8px; padding-bottom: 4px;">
                    <span class="bold text-primary">ព័ត៌មានសិស្ស / Student Info</span>
                </div>
                
                <table width="100%">
                    <tr>
                        <td>
                            <div class="info-label">ឈ្មោះសិស្ស / Name</div>
                            <div class="info-value muol" style="font-size: 11px;">{{ $student->userInformation->full_name_kh ?? 'N/A' }}</div>
                            <div class="info-label">លេខសម្គាល់ / ID</div>
                            <div class="info-value"> {{ $student->code ?? 'N/A' }}</div>

                                                                                                <barcode code="{{ $student->code }}" type="C128A" size="0.7" height="0.5"  />


                        </td>
                        <td class="text-right" style="vertical-align: top;">
                            <div class="barcode-container">
                                <barcode code="{{ $student->code ?? ''}}" type="C128" size="0.8" height="0.6" text="false" />
                            </div>
                        </td>
                    </tr>
                </table>
            </td>

            <td width="4%"></td> <td width="48%" class="info-box">
                <div style="border-bottom: 1px solid #ddd; margin-bottom: 8px; padding-bottom: 4px;">
                    <span class="bold text-primary">ព័ត៌មានសិក្សា / Academic Info</span>
                </div>
                
                <table width="100%">
                    <tr>
                        <td width="50%">
                            <div class="info-label">ជំនាញ / Major</div>
                            <div class="info-value">{{ $reg?->majorPricing?->majorDegreeLevel?->major?->name ?? '-' }}</div>
                            
                            <div class="info-label">កម្រិត / Degree</div>
                            <div class="info-value">{{ $reg?->majorPricing?->majorDegreeLevel?->degreeLevel?->name ?? '-' }}</div>
                        </td>
                        <td width="50%">
                            <div class="info-label">ឆ្នាំសិក្សា / Academic Year</div>
                            <div class="info-value">{{ $reg?->majorPricing?->academicYear?->name ?? '-' }}</div>

                            <div class="info-label">មហាវិទ្យាល័យ / Faculty</div>
                            <div class="info-value">{{ $reg?->majorPricing?->majorDegreeLevel?->major?->department?->faculty?->name ?? '-' }}</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="styled-table">
        <thead>
            <tr >
                <th class="text-center" width="5%">No.</th>
                <th width="15%">កាលបរិច្ឆេទ<br><small>Date</small></th>
                <th width="20%">បរិយាយ<br><small>Description</small></th>
                <th width="15%">វិធីសាស្ត្រ<br><small>Method</small></th>
                <th class="text-right" width="15%">តម្លៃត្រូវបង់<br><small>Due</small></th>
                <th class="text-right" width="15%">បានបង់<br><small>Paid</small></th>
                <th class="text-right" width="15%">នៅសល់<br><small>Balance</small></th>
            </tr>
        </thead>
        <tbody>
            @php 
                $total_due = 0;
                $total_paid = 0;
                $total_balance = 0;
            @endphp

            @foreach ($payments as $index => $p)
                @php
                    $total_due += $p->amount_due;
                    $total_paid += $p->amount_paid;
                    // Usually balance isn't summed up in a ledger, but we take the latest. 
                    // However, based on your logic:
                    $total_balance = $p->balance; 
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ \Carbon\Carbon::parse($p->payment_date)->format('d-M-Y') }}</td>
                    <td>
                        <span class="bold">Tuition Fee</span><br>
                        <span class="text-muted" style="font-size:9px;">{{ $p->transaction_ref ?? '-' }}</span>
                    </td>

                    <td>
                        {{ $p->payment_method ?? 'Cash' }} <br>

                        <span style="font-size:9px; color: {{ $p->payment_status == 'paid' ? 'green' : 'orange' }}">
                            ({{ ucfirst($p->payment_status) }})
                        </span>

                                                    ({{ ucfirst($p->verify_status) }})


                        
                    </td>



                    <td class="text-right">${{ number_format($p->amount_due, 2) }}</td>
                    <td class="text-right bold text-primary">${{ number_format($p->amount_paid, 2) }}</td>
                    <td class="text-right text-muted">${{ number_format($p->balance, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="w-100" style="margin-top: 10px;">
        <tr>
            <td width="60%" style="vertical-align: top;">
                <p style="font-size: 10px; color: #666;">
                    <strong>Note:</strong><br>
                    - សូមរក្សាវិក្កយបត្រនេះទុកជាឯកសារយោង។<br>
                    - Please keep this invoice for your reference.<br>
                    - Generated by: <span class="text-primary">{{ Auth::user()->name ?? 'System' }}</span> on {{ now()->format('d/m/Y h:i A') }}
                </p>
            </td>

            <td width="40%">
                <div class="total-box">
                    <table width="100%">
                        <tr>
                            <td class="text-right">ទឹកប្រាក់បានបង់សរុប (Total Paid):</td>
                            <td class="text-right bold" style="font-size: 12px;">${{ number_format($total_paid, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="text-right">ទឹកប្រាក់នៅសល់ (Balance):</td>
                            <td class="text-right" style="color: #dc3545;">${{ number_format($total_balance, 2) }}</td>
                        </tr>
                        <tr>
                            <td colspan="2"><div class="grand-total text-center">THANK YOU</div></td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <table class="w-100" style="margin-top: 50px; text-align: center;">
        <tr>
            <td width="33%">
                <div class="bold mb-2">បេឡាករ / Cashier</div>
                <br><br><br>
                <div style="border-top: 1px dotted #ccc; width: 60%; margin: 0 auto;"></div>
            </td>
            <td width="33%"></td>
            <td width="33%">
                <div class="bold mb-2">សិស្ស / Student</div>
                <br><br><br>
                <div style="border-top: 1px dotted #ccc; width: 60%; margin: 0 auto;"></div>
            </td>
        </tr>
    </table>

</body>
</html>