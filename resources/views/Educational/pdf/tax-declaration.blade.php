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
        body { font-family: 'battambang'; font-size: 11px; margin: 0; padding: 20px; color: #334155; }
        .header { text-align: center; margin-bottom: 40px; border-bottom: 2px solid #2563eb; padding-bottom: 20px; }
        .title { font-family: 'muol'; font-size: 20px; color: #1e40af; }
        .subtitle { font-size: 14px; margin-top: 5px; color: #64748b; }
        
        .section-title { font-family: 'muol'; font-size: 13px; color: #1e40af; margin: 25px 0 10px 0; border-left: 5px solid #2563eb; padding-left: 10px; background: #eff6ff; }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #e2e8f0; padding: 10px; text-align: left; }
        th { background: #f8fafc; font-family: 'muol'; font-size: 10px; color: #475569; }
        
        .amount { text-align: right; font-family: 'Courier New', Courier, monospace; font-weight: bold; }
        .tax-important { background: #fff7ed; color: #c2410c; font-weight: bold; }
        
        .summary-grid { width: 100%; margin-top: 30px; }
        .summary-card { padding: 15px; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 10px; }
        .summary-label { font-family: 'KHMMOOL'; font-size: 10px; color: #64748b; }
        .summary-value { font-size: 18px; color: #0f172a; font-weight: bold; text-align: right; }
        
        .footer { margin-top: 60px; font-size: 10px; text-align: center; color: #94a3b8; font-style: italic; }
        .signature-box { margin-top: 40px; width: 100%; }
        .signature-item { width: 200px; float: right; text-align: center; }
        .signature-line { margin-top: 50px; border-top: 1px solid #d1d5db; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">របាយការណ៍ប្រកាសពន្ធ (Tax Declaration Report)</div>
        <div class="subtitle">សាកលវិទ្យាល័យជាតិមានជ័យ | ឆ្នាំ ២០២៦</div>
        <div style="margin-top: 10px;">កាលបរិច្ឆេទ: {{ $date }} | អ្នករៀបចំ: {{ $exportedBy }}</div>
    </div>

    <div class="section-title">A. ពន្ធលើប្រាក់ចំណូល (Income Tax Summary)</div>
    <table>
        <thead>
            <tr>
                <th>បរិយាយ (Description)</th>
                <th width="150">មូលដ្ឋានគិតពន្ធ (Base Amount)</th>
                <th width="100">អត្រាពន្ធ (Rate)</th>
                <th width="150">ពន្ធត្រូវបង់ (Tax Amount)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>ប្រាក់ចំណូលសរុប (Total Revenue)</td>
                <td class="amount">${{ number_format($taxData['revenue'], 2) }}</td>
                <td style="text-align: center;">-</td>
                <td class="amount">-</td>
            </tr>
            <tr>
                <td>ពន្ធលើប្រាក់ចំណេញ (TOI - Estimated)</td>
                <td class="amount">${{ number_format($taxData['estimated_profit'], 2) }}</td>
                <td style="text-align: center;">20%</td>
                <td class="amount">${{ number_format($taxData['toi'], 2) }}</td>
            </tr>
            <tr class="tax-important">
                <td>ប្រាក់រំដោះពន្ធលើប្រាក់ចំណូល (PTOI)</td>
                <td class="amount">${{ number_format($taxData['revenue'], 2) }}</td>
                <td style="text-align: center;">1%</td>
                <td class="amount">${{ number_format($taxData['ptoi'], 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">B. អាករលើតម្លៃបន្ថែម (Value Added Tax - VAT)</div>
    <table>
        <thead>
            <tr>
                <th>បរិយាយ (Description)</th>
                <th width="150">មូលដ្ឋានគិតអាករ (Taxable Base)</th>
                <th width="100">អត្រាអាករ (Rate)</th>
                <th width="150">អាករត្រូវបង់ (VAT Amount)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>ការលក់/សេវាកម្មជាប់អាករ (Taxable Sales)</td>
                <td class="amount">${{ number_format($taxData['revenue'], 2) }}</td>
                <td style="text-align: center;">10%</td>
                <td class="amount">${{ number_format($taxData['vat'], 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">C. ពន្ធកាត់ទុក (Withholding Tax - WHT Summary)</div>
    <table>
        <thead>
            <tr>
                <th>បរិយាយ (Description)</th>
                <th width="150">ទឹកប្រាក់សរុប (Base)</th>
                <th width="100">អត្រា (Rate)</th>
                <th width="150">ពន្ធត្រូវកាត់ (WHT)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>សេវាកម្មរដ្ឋបាល និងប្រឹក្សាយោបល់ (Services)</td>
                <td class="amount">${{ number_format($taxData['revenue'] * 0.1, 2) }}</td>
                <td style="text-align: center;">15%</td>
                <td class="amount">${{ number_format($taxData['wht'] * 0.1, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">D. សេចក្តីសង្ខេបពន្ធប្រចាំខែ និងឆ្នាំ (Tax Totals)</div>
    <div style="width: 100%;">
        <div style="width: 48%; float: left;" class="summary-card">
            <div class="summary-label">សរុបពន្ធប្រចាំខែ (Monthly Tax Total)</div>
            <div class="summary-value" style="color: #c2410c;">${{ number_format($taxData['monthly_tax'], 2) }}</div>
        </div>
        <div style="width: 48%; float: right;" class="summary-card">
            <div class="summary-label">ពន្ធប្រចាំឆ្នាំប៉ាន់ស្មាន (Est. Yearly Tax)</div>
            <div class="summary-value" style="color: #1e40af;">${{ number_format($taxData['yearly_tax'], 2) }}</div>
        </div>
        <div style="clear: both;"></div>
    </div>

    <div class="signature-box">
        <div class="signature-item">
            <div class="summary-label">ហត្ថលេខាអ្នករៀបចំ</div>
            <div class="signature-line"></div>
            <div style="margin-top: 5px;">{{ $exportedBy }}</div>
        </div>
    </div>

    <div class="footer">
        របាយការណ៍នេះត្រូវបានរៀបចំឡើងសម្រាប់ការតាមដានផ្ទៃក្នុង និងការត្រៀមប្រកាសពន្ធនៅអគ្គនាយកដ្ឋានពន្ធដារ។
    </div>
</body>
</html>
