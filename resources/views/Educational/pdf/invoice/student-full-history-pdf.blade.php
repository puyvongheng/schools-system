<table width="100%" style="margin-bottom: 30px; border-bottom: 2px solid #0B3D91; padding-bottom: 15px;">
    <tr>
        <td width="60%" valign="bottom">
            <div style="font-family: muol; font-size: 20px; color: #0B3D91; margin-bottom: 10px;">ប្រវត្តិបង់ប្រាក់សរុប (Full Payment Ledger)</div>
            <div style="font-size: 14px;">
                ឈ្មោះនិស្សិត៖ <strong style="font-family: muol;">{{ $student->userInformation->full_name_kh ?? 'N/A' }}</strong><br>
                លេខសម្គាល់៖ <strong>{{ $student->code ?? 'N/A' }}</strong>
            </div>
        </td>
        <td width="40%" align="right" valign="bottom">
            <div style="font-size: 12px; color: #666;">កាលបរិច្ឆេទបោះពុម្ព៖ {{ now()->format('d/m/Y H:i') }}</div>
        </td>
    </tr>
</table>

<table width="100%" style="border-collapse: collapse; font-family: 'battambang'; font-size: 13px;">
    <thead>
        <tr style="background-color: #0B3D91; color: #ffffff;">
            <th style="padding: 12px; border: 1px solid #0B3D91; text-align: center;">កាលបរិច្ឆេទ</th>
            <th style="padding: 12px; border: 1px solid #0B3D91; text-align: left;">ព័ត៌មានសិក្សា</th>
            <th style="padding: 12px; border: 1px solid #0B3D91; text-align: left;">ប្រតិបត្តិការ</th>
            <th style="padding: 12px; border: 1px solid #0B3D91; text-align: right;">ចំនួនទឹកប្រាក់</th>
            <th style="padding: 12px; border: 1px solid #0B3D91; text-align: right;">ប្រាក់នៅសល់</th>
        </tr>
    </thead>
    <tbody>
        @php $total_paid = 0; @endphp
        @foreach($payments as $index => $p)
            @php $total_paid += $p->amount_paid; @endphp
            <tr style="background-color: {{ $index % 2 == 0 ? '#ffffff' : '#f8f9fa' }};">
                <td align="center" style="padding: 10px; border-bottom: 1px solid #eee;">
                    {{ $p->payment_date ? date('d-M-Y', strtotime($p->payment_date)) : '---' }}
                </td>
                <td style="padding: 10px; border-bottom: 1px solid #eee;">
                    <div style="font-weight: bold; color: #333;">ឆ្នាំទី {{ $p->enrollment?->year_level ?? '---' }}</div>
                    <div style="font-size: 11px; color: #666;">{{ $p->register?->majorPricing?->majorDegreeLevel?->major?->name ?? '---' }}</div>
                </td>
                <td style="padding: 10px; border-bottom: 1px solid #eee;">
                    <span style="display: inline-block; background: #eef2ff; color: #4338ca; padding: 2px 8px; border-radius: 4px; font-size: 11px; margin-bottom: 4px;">
                        {{ $p->paymentMethod?->name ?? 'Cash' }}
                    </span>
                    <div style="font-size: 11px; color: #888;">Ref: {{ $p->transaction_ref ?? '---' }}</div>
                </td>
                <td align="right" style="padding: 10px; border-bottom: 1px solid #eee; font-weight: bold; color: #0B3D91;">
                    ${{ number_format($p->amount_paid, 2) }}
                </td>
                <td align="right" style="padding: 10px; border-bottom: 1px solid #eee; color: #dc2626; font-weight: bold;">
                    ${{ number_format($p->balance, 2) }}
                </td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="3" align="right" style="padding: 15px; background-color: #f1f5f9; font-family: muol; font-size: 14px; border-bottom-left-radius: 8px;">
                សរុបទឹកប្រាក់បានបង់ (Grand Total Paid):
            </td>
            <td align="right" style="padding: 15px; background-color: #0B3D91; color: white; font-size: 16px; font-weight: bold;">
                ${{ number_format($total_paid, 2) }}
            </td>
            <td style="background-color: #f1f5f9; border-bottom-right-radius: 8px;"></td>
        </tr>
    </tfoot>
</table>

<table width="100%" style="margin-top: 50px;">
    <tr>
        <td align="center" width="50%">
            <div style="font-family: muol; font-size: 13px; margin-bottom: 60px;">បេឡាករ / Cashier</div>
            <div style="border-top: 1px dotted #ccc; width: 150px;"></div>
        </td>
        <td align="center" width="50%">
            <div style="font-family: muol; font-size: 13px; margin-bottom: 60px;">និស្សិត / Student</div>
            <div style="border-top: 1px dotted #ccc; width: 150px;"></div>
        </td>
    </tr>
</table>
