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
        line-height: 1.9;
        color: #333;
    }

    /* Typography Utilities */
    .muol { font-family: 'muol', sans-serif; }
    .bold { font-weight: bold; }
    .Kantumruy_Pro { font-family: 'Kantumruy_Pro'; }

    
    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .header-section { margin-bottom: 20px; }
    
    .profile-container { width: 100%; border-collapse: collapse; margin-top: 20px; }
.photo-box { 
        width: 120px; 
        height: 150px; 
        border: 1px solid #000; 
        overflow: hidden;
        display: block;
    }
    /* បង្ខំឱ្យរូបថតរត់ពេញ Box ទោះទំហំដើមប៉ុណ្ណាក៏ដោយ */
    .photo-box img { 
        width: 120px; 
        height: 150px;
    }
    
    .section-title { 
        font-family: 'muol'; 
        font-size: 13px; 
        background: #f0f0f0; 
        padding: 5px 10px; 
        margin-top: 20px; 
        border-left: 4px solid #000;
    }
    
    .data-row { margin-bottom: 8px; border-bottom: 1px dotted #ccc; padding-bottom: 3px; }
    .label { font-weight: bold; width: 180px; display: inline-block; }
    
    .table-enroll { width: 100%; border-collapse: collapse; margin-top: 10px; }
    .table-enroll th, .table-enroll td { border: 1px solid #ccc; padding: 8px; text-align: left; }
    .table-enroll th { background: #f9f9f9; font-family: 'muol'; font-size: 11px; }
</style>
</head>
<body>

    <div class="header-section text-center">
        <div class="muol" style="font-size: 16px;">ព្រះរាជាណាចក្រកម្ពុជា</div>
        <div class="muol" style="font-size: 15px;">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
        <div style="font-family: tacteng; font-size: 30px; color: #D4AF37; line-height: 0.5;">3</div>
        <h2 class="muol" style="margin-top: 20px; border-bottom: 2px solid #000; display: inline-block; padding-bottom: 5px;">
            ប្រវត្តិរូបសិស្ស (STUDENT PROFILE)
        </h2>
    </div>

    <table width="100%">
        <tr>
            <td style="vertical-align: top;">
                <div class="data-row"><span class="label">អត្តលេខសិស្ស (ID):</span> <span class="bold">{{ $student->code }}</span></div>
                <div class="data-row"><span class="label">ឈ្មោះខ្មែរ:</span> <span class="muol">{{ $student->userInformation->first_name }} {{ $student->userInformation->last_name }}</span></div>
                <div class="data-row"><span class="label">ឈ្មោះឡាតាំង:</span> <span style="text-transform: uppercase;">{{ $student->userInformation->latin_first_name }} {{ $student->userInformation->latin_last_name }}</span></div>
                <div class="data-row"><span class="label">ភេទ:</span> {{ $student->userInformation->gender == 'male' ? 'ប្រុស' : 'ស្រី' }}</div>
                <div class="data-row"><span class="label">ថ្ងៃ ខែ ឆ្នាំកំណើត:</span> {{ \Carbon\Carbon::parse($student->userInformation->dob)->format('d/m/Y') }}</div>
                <div class="data-row"><span class="label">លេខទូរស័ព្ទ:</span> {{ $student->userInformation->phone ?? '---' }}</div>
            </td>
    <td width="150" style="vertical-align: top;" align="right">
                <div class="photo-box">
                    @if($student->userInformation->avatar)
                        <img src="{{ public_path('storage/' . $student->userInformation->avatar) }}" width="120" height="150">
                    @else
                        <table width="100%" height="150" style="border: 1px solid #ccc;">
                            <tr>
                                <td align="center" style="vertical-align: middle; color: #ccc;">រូបថត 4x6</td>
                            </tr>
                        </table>
                    @endif
                </div>
                <div style="margin-top: 10px; text-align: right;">
                    <div style="padding-right: 25px;">
                        <qrcode code="{{ $student->code }}" size="0.6" error="M" />
                    </div>
                </div>
            </td>

        </tr>
    </table>

    <div class="section-title">ទីកន្លែងកំណើត និង អាសយដ្ឋានបច្ចុប្បន្ន</div>
    <div class="data-row"><span class="label">ទីកន្លែងកំណើត:</span> {{ $student->userInformation->birthAddress->name ?? '---' }}</div>
    <div class="data-row"><span class="label">អាសយដ្ឋានបច្ចុប្បន្ន:</span> {{ $student->userInformation->currentAddress->name ?? '---' }}</div>

    <div class="section-title">ព័ត៌មានអាណាព្យាបាល</div>
    <table width="100%">
        <tr>
            <td width="50%" style="vertical-align: top; border-right: 1px solid #eee; padding-right: 10px;">
                <div class="bold" style="text-decoration: underline;">ព័ត៌មានឪពុក:</div>
                @if($student->dad)
                    <div>ឈ្មោះ: {{ $student->dad->userInformation->full_name }}</div>
                    <div>ទូរស័ព្ទ: {{ $student->dad->userInformation->phone ?? '---' }}</div>
                @else
                    <div>ពុំមានទិន្នន័យ</div>
                @endif
            </td>
            <td width="50%" style="vertical-align: top; padding-left: 10px;">
                <div class="bold" style="text-decoration: underline;">ព័ត៌មានម្តាយ:</div>
                @if($student->mom)
                    <div>ឈ្មោះ: {{ $student->mom->userInformation->full_name }}</div>
                    <div>ទូរស័ព្ទ: {{ $student->mom->userInformation->phone ?? '---' }}</div>
                @else
                    <div>ពុំមានទិន្នន័យ</div>
                @endif
            </td>
        </tr>
    </table>

    <div class="section-title">ប្រវត្តិសិក្សានៅក្នុងសាកលវិទ្យាល័យ</div>
    <table class="table-enroll">
        <thead>
            <tr>
                <th>ឆ្នាំសិក្សា</th>
                <th>ជំនាញ/ឯកទេស</th>
                <th>កម្រិត</th>
                <th>ស្ថានភាព</th>
            </tr>
        </thead>
        <tbody>
            @foreach($student->enrollments as $enroll)
            <tr>
                <td>{{ $enroll->academicYear->name ?? '---' }}</td>
                <td>{{ $enroll->major->name ?? '---' }}</td>
                <td>{{ $enroll->level_type }} - {{ $enroll->year_level }}</td>
                <td>{{ strtoupper($enroll->status) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-top: 50px;">
        <table width="100%">
            <tr>
                <td width="60%"></td>
                <td class="text-center">
                    ថ្ងៃទី........ខែ........ឆ្នាំ ២០....<br>
                    <span class="muol">ហត្ថលេខា និងឈ្មោះមន្ត្រីទទួលបន្ទុក</span>
                    <br><br><br><br>
                    <span class="muol">{{ Auth::user()->name }}</span>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>