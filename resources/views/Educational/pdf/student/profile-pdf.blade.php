<!DOCTYPE html>
<html lang="km">

<head>
    <meta charset="UTF-8">
    <title>Student Profile - {{ $student->code }}</title>
    <style>
        @page {
            margin: 40px;
            footer: page-footer;
        }

        body {
            font-family: 'Battambang', sans-serif;
            font-size: 11px;
            line-height: 1.6;
            color: #2c3e50;
            background-color: #fff;
        }

        /* Typography Utilities */
        .muol {
            font-family: 'muol', sans-serif;
            font-weight: normal;
        }

        .bold {
            font-weight: bold;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .text-blue {
            color: #1a73e8;
        }

        .text-uppercase {
            text-transform: uppercase;
        }

        /* Header Layout */
        .header-container {
            width: 100%;
            margin-bottom: 30px;
        }

        .kingdom-header {
            margin-bottom: 20px;
        }

        .main-title {
            color: #1a73e8;
            font-size: 18px;
            margin-top: 10px;
            border-bottom: 2px solid #1a73e8;
            display: inline-block;
            padding-bottom: 5px;
        }

        /* Grid Layout for Personal Info */
        .profile-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .info-cell {
            vertical-align: top;
            padding: 5px 0;
        }

        .label {
            font-weight: bold;
            color: #64748b;
            width: 140px;
            display: inline-block;
        }

        .value {
            color: #1e293b;
        }

        /* Photo Box */
        .photo-container {
            width: 130px;
            text-align: right;
            vertical-align: top;
        }

        .photo-box {
            width: 120px;
            height: 150px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            background-color: #f8fafc;
        }

        .photo-box img {
            width: 120px;
            height: 150px;
            object-fit: cover;
        }

        .photo-placeholder {
            width: 100%;
            height: 100%;
            display: table;
        }

        .photo-placeholder span {
            display: table-cell;
            vertical-align: middle;
            text-align: center;
            color: #94a3b8;
            font-size: 10px;
        }

        /* Section Styling */
        .section-header {
            background-color: #f1f5f9;
            padding: 8px 15px;
            margin: 20px 0 15px 0;
            border-radius: 6px;
            border-left: 5px solid #1a73e8;
        }

        .section-header span {
            font-family: 'muol';
            font-size: 14px;
            color: #1e293b;
        }

        /* Cards for Parents */
        .parent-container {
            width: 100%;
            border-collapse: separate;
            border-spacing: 15px 0;
            margin: 0 -15px;
        }

        .parent-card {
            width: 50%;
            padding: 15px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background-color: #fcfcfc;
            vertical-align: top;
        }

        .parent-card h4 {
            margin: 0 0 10px 0;
            color: #1a73e8;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 5px;
        }

        .parent-info-row {
            margin-bottom: 4px;
        }

        /* Tables */
        .modern-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }

        .modern-table th {
            background-color: #f8fafc;
            color: #475569;
            font-family: 'muol';
            font-size: 11px;
            padding: 12px 10px;
            text-align: left;
            border-bottom: 2px solid #e2e8f0;
        }

        .modern-table td {
            padding: 10px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
        }

        .status-badge {
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-active {
            background-color: #dcfce7;
            color: #15803d;
        }

        .status-default {
            background-color: #f1f5f9;
            color: #475569;
        }

        /* Footer */
        .signature-section {
            margin-top: 40px;
        }

        .qr-section {
            margin-top: 10px;
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="header-container text-center">
        <div class="kingdom-header">
            <div class="muol" style="font-size: 18px;">ព្រះរាជាណាចក្រកម្ពុជា</div>
            <div class="muol" style="font-size: 16px;">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
            <div style="font-family: tacteng; font-size: 30px; color: #D4AF37; line-height: 0.5; margin-top: 5px;">3
            </div>
        </div>
        <h2 class="muol main-title">ប្រវត្តិរូបសិស្ស (STUDENT PROFILE)</h2>
    </div>

    <table class="profile-grid" style="table-layout: fixed; width: 100%;">
        <tr>
            <td class="info-cell" style="width: auto;">
                <div style="margin-bottom: 12px;">
                    <span class="label">អត្តលេខសិស្ស (ID):</span>
                    <span class="bold text-blue" style="font-size: 14px;">{{ $student->code }}</span>
                </div>

                <div style="margin-bottom: 8px;">
                    <span class="label">ឈ្មោះខ្មែរ:</span>
                    <span class="muol" style="font-size: 13px;">{{ $student->userInformation->first_name }}
                        {{ $student->userInformation->last_name }}</span>
                </div>

                <div style="margin-bottom: 8px;">
                    <span class="label">ឈ្មោះឡាតាំង:</span>
                    <span class="bold text-uppercase">{{ $student->userInformation->latin_first_name }}
                        {{ $student->userInformation->latin_last_name }}</span>
                </div>

                <div style="margin-bottom: 8px;">
                    <span class="label">ភេទ / Gender:</span>
                    <span
                        class="value">{{ $student->userInformation->gender == 'male' ? 'ប្រុស (Male)' : 'ស្រី (Female)' }}</span>
                </div>

                <div style="margin-bottom: 8px;">
                    <span class="label">ថ្ងៃខែឆ្នាំកំណើត:</span>
                    <span
                        class="value">{{ $student->userInformation->dob ? \Carbon\Carbon::parse($student->userInformation->dob)->format('d-M-Y') : '---' }}</span>
                </div>

                <div style="margin-bottom: 8px;">
                    <span class="label">លេខទូរស័ព្ទ:</span>
                    <span class="value bold">{{ $student->userInformation->phone ?? '---' }}</span>
                </div>

                <div style="margin-bottom: 8px;">
                    <span class="label">អ៊ីម៉ែល (Email):</span>
                    <span
                        class="value">{{ $student->userInformation->user->email ?? $student->userInformation->email ?? '---' }}</span>
                </div>
            </td>

            <td class="photo-container" style="width: 140px; text-align: right;">
                <div class="photo-box">
                    @if($student->userInformation->avatar && file_exists(public_path('storage/' . $student->userInformation->avatar)))
                        <img src="{{ public_path('storage/' . $student->userInformation->avatar) }}" width="120"
                            height="150" style="width: 120px; height: 150px; display: block;">
                    @else
                        <div class="photo-placeholder">
                            <span>រូបថត 4x6<br>(No Photo)</span>
                        </div>
                    @endif
                </div>
                <div class="qr-section">
                    <qrcode code="{{ $student->code }}" size="0.45" error="M" />
                </div>
            </td>
        </tr>
    </table>

    <div class="section-header">
        <span>ទីកន្លែងកំណើត និង អាសយដ្ឋានបច្ចុប្បន្ន</span>
    </div>
    <div style="padding-left: 10px;">
        <div style="margin-bottom: 8px;">
            <span class="label">ទីកន្លែងកំណើត:</span>
            <span class="value">{{ $student->userInformation->birthAddress->name ?? '---' }}</span>
        </div>
        <div>
            <span class="label">អាសយដ្ឋានបច្ចុប្បន្ន:</span>
            <span class="value">{{ $student->userInformation->currentAddress->name ?? '---' }}</span>
        </div>
    </div>

    <div class="section-header">
        <span>ព័ត៌មានអាណាព្យាបាល (Guardian Details)</span>
    </div>

    <table class="parent-container">
        <tr>
            <td class="parent-card">
                <h4 class="muol">ព័ត៌មានឪពុក (FATHER)</h4>
                @php $dad = $student->userInformation->dad; @endphp
                @if($dad && ($dad->first_name || $dad->last_name))
                    <div class="parent-info-row">
                        <span style="color: #64748b; width: 80px; display: inline-block;">ឈ្មោះ:</span>
                        <span class="bold">{{ $dad->first_name }} {{ $dad->last_name }}</span>
                    </div>
                    <div class="parent-info-row">
                        <span style="color: #64748b; width: 80px; display: inline-block;">ឡាតាំង:</span>
                        <span class="text-uppercase">{{ $dad->latin_first_name }} {{ $dad->latin_last_name }}</span>
                    </div>
                    <div class="parent-info-row">
                        <span style="color: #64748b; width: 80px; display: inline-block;">មុខរបរ:</span>
                        <span>{{ $dad->profession ?? '---' }}</span>
                    </div>
                    <div class="parent-info-row">
                        <span style="color: #64748b; width: 80px; display: inline-block;">ថ្ងៃកំណើត:</span>
                        <span>{{ $dad->dob ? \Carbon\Carbon::parse($dad->dob)->format('d-M-Y') : '---' }}</span>
                    </div>
                    <div>
                        <span style="color: #64748b; width: 80px; display: inline-block;">ទូរស័ព្ទ:</span>
                        <span class="bold text-blue">{{ $dad->phone ?? '---' }}</span>
                    </div>
                @else
                    <div style="color: #94a3b8; font-style: italic; padding: 20px 0; text-align: center;">ពុំមានទិន្នន័យ /
                        No Data</div>
                @endif
            </td>

            <td class="parent-card">
                <h4 class="muol">ព័ត៌មានម្តាយ (MOTHER)</h4>
                @php $mom = $student->userInformation->mom; @endphp
                @if($mom && ($mom->first_name || $mom->last_name))
                    <div class="parent-info-row">
                        <span style="color: #64748b; width: 80px; display: inline-block;">ឈ្មោះ:</span>
                        <span class="bold">{{ $mom->first_name }} {{ $mom->last_name }}</span>
                    </div>
                    <div class="parent-info-row">
                        <span style="color: #64748b; width: 80px; display: inline-block;">ឡាតាំង:</span>
                        <span class="text-uppercase">{{ $mom->latin_first_name }} {{ $mom->latin_last_name }}</span>
                    </div>
                    <div class="parent-info-row">
                        <span style="color: #64748b; width: 80px; display: inline-block;">មុខរបរ:</span>
                        <span>{{ $mom->profession ?? '---' }}</span>
                    </div>
                    <div class="parent-info-row">
                        <span style="color: #64748b; width: 80px; display: inline-block;">ថ្ងៃកំណើត:</span>
                        <span>{{ $mom->dob ? \Carbon\Carbon::parse($mom->dob)->format('d-M-Y') : '---' }}</span>
                    </div>
                    <div>
                        <span style="color: #64748b; width: 80px; display: inline-block;">ទូរស័ព្ទ:</span>
                        <span class="bold text-blue">{{ $mom->phone ?? '---' }}</span>
                    </div>
                @else
                    <div style="color: #94a3b8; font-style: italic; padding: 20px 0; text-align: center;">ពុំមានទិន្នន័យ /
                        No Data</div>
                @endif
            </td>
        </tr>
    </table>

    <div class="section-header">
        <span>ប្រវត្តិសិក្សានៅក្នុងសាកលវិទ្យាល័យ (Academic History)</span>
    </div>

    <table class="modern-table">
        <thead>
            <tr>
                <th width="15%">ឆ្នាំសិក្សា</th>
                <th width="45%">ជំនាញ/ឯកទេស (Major)</th>
                <th width="20%">ឆ្នាំទី / ឆមាស</th>
                <th width="20%">ស្ថានភាព</th>
            </tr>
        </thead>
        <tbody>
            @forelse($student->enrollments as $enroll)
                <tr>
                    <td class="bold">{{ $enroll->academicYear->name ?? '---' }}</td>
                    <td>
                        <div class="bold">{{ $enroll->major->name ?? '---' }}</div>
                        <div style="font-size: 9px; color: #64748b;">{{ $enroll->major->department->name ?? '' }}</div>
                    </td>
                    <td>Year {{ $enroll->year_level }}</td>
                    <td class="text-center">
                        <span class="status-badge {{ $enroll->status == 'active' ? 'status-active' : 'status-default' }}">
                            {{ $enroll->status }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center" style="padding: 20px; color: #94a3b8;">មិនទាន់មានទិន្នន័យចុះឈ្មោះ /
                        No Enrollment Records</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="signature-section">
        <table width="100%">
            <tr>
                <td width="60%"></td>
                <td class="text-center">
                    <div style="margin-bottom: 10px;">ថ្ងៃទី........ខែ........ឆ្នាំ ២០....</div>
                    <div class="muol" style="font-size: 12px; margin-bottom: 60px;">ហត្ថលេខា និងឈ្មោះមន្ត្រីទទួលបន្ទុក
                    </div>
                    <div class="muol"
                        style="border-bottom: 1px dotted #ccc; display: inline-block; min-width: 150px; padding-bottom: 5px;">
                        {{ Auth::user()->name }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <htmlpagefooter name="page-footer">
        <div
            style="border-top: 1px solid #e2e8f0; padding-top: 10px; font-size: 9px; color: #94a3b8; text-align: center;">
            Student Profile - Generated on {{ date('d-M-Y H:i') }} | Page {PAGENO} of {nbpg}
        </div>
    </htmlpagefooter>

</body>

</html>
