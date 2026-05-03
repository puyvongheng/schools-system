<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Report {{ $year }}</title>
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
            font-size: 12px;
            color: #333;
            line-height: 1.6;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #6366f1;
            padding-bottom: 10px;
        }
        .header h1 {
            font-family: 'KhmerOSmuol', sans-serif;
            color: #6366f1;
            margin: 0;
            font-size: 20px;
        }
        .header p {
            margin: 5px 0 0;
            color: #666;
        }
        .kpi-container {
            width: 100%;
            margin-bottom: 30px;
        }
        .kpi-card {
            width: 31%;
            display: inline-block;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            vertical-align: top;
            margin-right: 1.5%;
        }
        .kpi-card:last-child {
            margin-right: 0;
        }
        .kpi-title {
            color: #64748b;
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .kpi-value {
            color: #1e293b;
            font-size: 18px;
            font-weight: 800;
        }
        .section-title {
            font-family: 'KhmerOSmuol', sans-serif;
            font-size: 14px;
            color: #334155;
            border-left: 4px solid #6366f1;
            padding-left: 10px;
            margin: 20px 0 15px;
        }
        .chart-container {
            width: 100%;
            text-align: center;
            margin-bottom: 30px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 15px;
        }
        .chart-image {
            max-width: 100%;
            height: auto;
        }
        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            font-size: 10px;
            color: #94a3b8;
            text-align: center;
            border-top: 1px solid #e2e8f0;
            padding-top: 5px;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .table th, .table td {
            border: 1px solid #e2e8f0;
            padding: 10px;
            text-align: left;
        }
        .table th {
            background-color: #f1f5f9;
            color: #475569;
            font-weight: bold;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>របាយការណ៍សង្ខេបប្រព័ន្ធគ្រប់គ្រងសាលារៀន</h1>
        <p>ប្រចាំឆ្នាំសិក្សា {{ $year }} | គិតត្រឹមថ្ងៃទី {{ $date }}</p>
    </div>

    <div class="section-title">ស្ថិតិសង្ខេប (KPI Summary)</div>
    <div class="kpi-container">
        <div class="kpi-card">
            <div class="kpi-title">សិស្សសរុប (Total Students)</div>
            <div class="kpi-value">{{ number_format($total['totalStudents']) }} នាក់</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-title">ចំណូលសរុប (Total Revenue)</div>
            <div class="kpi-value">${{ number_format($total['totalRevenue'], 2) }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-title">បំណុលសរុប (Total Debt)</div>
            <div class="kpi-value" style="color: #ef4444;">${{ number_format($total['totalDebt'], 2) }}</div>
        </div>
    </div>

    <div class="kpi-container">
        <div class="kpi-card">
            <div class="kpi-title">អ្នកដាក់ពាក្យ (Applicants)</div>
            <div class="kpi-value">{{ number_format($total['totalApplicants']) }} នាក់</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-title">គ្រូបង្រៀន (Teachers)</div>
            <div class="kpi-value">{{ number_format($total['totalTeacher']) }} នាក់</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-title">ជំនាញសិក្សា (Majors)</div>
            <div class="kpi-value">{{ number_format($total['totalMajors']) }} ជំនាញ</div>
        </div>
    </div>

    @if(isset($chartImages['monthly']))
        <div class="section-title">និន្នាការប្រចាំខែ (Monthly Performance)</div>
        <div class="chart-container">
            <img src="{{ $chartImages['monthly'] }}" class="chart-image" alt="Monthly Chart">
        </div>
    @endif

    <div class="page-break"></div>

    <div class="header">
        <h1>របាយការណ៍សង្ខេបប្រព័ន្ធគ្រប់គ្រងសាលារៀន</h1>
        <p>ការបែងចែកជំនាញ និងស្ថានភាពអ្នកដាក់ពាក្យ</p>
    </div>

    <div style="width: 100%;">
        <div style="width: 48%; display: inline-block; vertical-align: top;">
            <div class="section-title">ការបែងចែកជំនាញ (Major Distribution)</div>
            @if(isset($chartImages['majors']))
                <div class="chart-container">
                    <img src="{{ $chartImages['majors'] }}" class="chart-image" alt="Major Chart">
                </div>
            @endif
            <table class="table">
                <thead>
                    <tr>
                        <th>ជំនាញ (Major)</th>
                        <th>ចំនួនសិស្ស</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($charts['majors'] as $major)
                        <tr>
                            <td>{{ $major['name'] }}</td>
                            <td>{{ $major['count'] }} នាក់</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="width: 48%; display: inline-block; vertical-align: top; margin-left: 3%;">
            <div class="section-title">ស្ថានភាពអ្នកដាក់ពាក្យ (Applicant Status)</div>
            @if(isset($chartImages['status']))
                <div class="chart-container">
                    <img src="{{ $chartImages['status'] }}" class="chart-image" alt="Status Chart">
                </div>
            @endif
        </div>
    </div>

    <div class="footer">
        របាយការណ៍ត្រូវបានបង្កើតដោយ {{ $exportedBy }} នៅថ្ងៃទី {{ $date }} | Educational Portal v1.0
    </div>
</body>
</html>
