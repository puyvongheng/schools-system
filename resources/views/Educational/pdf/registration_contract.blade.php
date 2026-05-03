<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 40px 65px; }
        body { 
            font-size: 14px; 
            color: #2c3e50;
            line-height: 1.8;
            font-family: 'battambang';
        }
        
        .header-table { width: 100%; border: none; margin-bottom: 5px; }
        .nation-section { text-align: center; vertical-align: top; }
        .nation-title { font-family: 'muol'; font-size: 16px; margin-bottom: 5px; }
        .nation-motto { font-family: 'muol'; font-size: 13px; }
        
        .main-title { 
            text-align: center; 
            font-family: 'muol'; 
            font-size: 18px; 
            color: #1a4d2e; 
            margin: 25px 0 5px 0;
            text-decoration: underline;
        }
        .academic-header { text-align: center; font-family: 'muol'; font-size: 13px; margin-bottom: 25px; }

        .content-body { text-align: justify; }
        .dot-line { border-bottom: 1px dotted #333; padding: 0 5px; font-weight: bold; color: #000; }
        
        .photo-container {
            width: 105px;
            height: 140px;
            border: 1px solid #ccc;
            text-align: center;
            overflow: hidden;
            float: right;
        }

        .section-title { font-family: 'muol'; font-size: 14px; margin-top: 15px; margin-bottom: 5px; color: #1a4d2e; }

        .fees-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .fees-table td {
            padding: 8px;
            border: 1px solid #ddd;
        }
        .fees-header { background-color: #f8f9fa; font-weight: bold; }

        .footer-table { width: 100%; margin-top: 30px; }
        .signature-area { text-align: center; width: 50%; }
        .highlight { font-weight: bold; color: #000; }
    </style>
</head>
<body>

@php
    $student = $registration->student;
    $info = $student->userInformation;
    $major = $registration->majorDegreeLevel;
@endphp

<table class="header-table">
    <tr>
        <td style="width: 35%; vertical-align: top;">
            <div style="font-family: 'muol'; font-size: 11px; color: #1a4d2e; line-height: 1.6;">
                ក្រសួងអប់រំ យុវជន និងកីឡា<br>
                សាកលវិទ្យាល័យជាតិមានជ័យ
            </div>
        </td>
        <td class="nation-section">
            <div class="nation-title">ព្រះរាជាណាចក្រកម្ពុជា</div>
            <div class="nation-motto">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
            <div style="margin-top: 8px;">
                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/1/10/National_Emblem_of_the_Kingdom_of_Cambodia.svg/100px-National_Emblem_of_the_Kingdom_of_Cambodia.svg.png" width="35" alt="Emblem">
            </div>
        </td>
        <td style="width: 30%; text-align: right; vertical-align: top;">
            <div class="photo-container">
                @if($info && $info->avatar)
                    <img src="{{ public_path('storage/' . $info->avatar) }}" style="width: 105px; height: 140px; object-fit: cover;">
                @else
                    <div style="line-height: 140px; color: #999; font-size: 11px;">រូបថត 4x6</div>
                @endif
            </div>
        </td>
    </tr>
</table>

<div class="main-title">កិច្ចសន្យាចុះឈ្មោះសិក្សា</div>
<div class="academic-header">ឆ្នាំសិក្សា៖ <span class="highlight">{{ $registration->academicYear->name }}</span> ជំនាន់{{ $registration->academicYear->generations }}</div>

<div class="content-body">
    <div class="section-title">១. ព័ត៌មានផ្ទាល់ខ្លួនរបស់សិស្ស (Student Identification)</div>
    <p>
        ឈ្មោះសិស្ស៖ <span class="dot-line">{{ $info->full_name }}</span> 
        អក្សរឡាតាំង៖ <span class="dot-line">{{ $info->full_latin_name }}</span>
        ភេទ៖ <span class="dot-line">{{ $info->gender === 'male' ? 'ប្រុស' : 'ស្រី' }}</span>
    </p>
    <p>
        ថ្ងៃ ខែ ឆ្នាំកំណើត៖ <span class="dot-line">{{ $info->dob }}</span>
        លេខអត្តលេខសិស្ស៖ <span class="dot-line">{{ $student->code }}</span>
    </p>
    <p>
        ទីកន្លែងកំណើត៖ <span class="dot-line">{{ $info->birthAddress->address_line1 ?? '................' }}</span>
    </p>
    <p>
        អាសយដ្ឋានបច្ចុប្បន្ន៖ <span class="dot-line">{{ $info->currentAddress->address_line1 ?? '................' }}</span>
    </p>

    <div class="section-title">២. ព័ត៌មានការសិក្សា (Academic Choice)</div>
    <p>
        កម្រិតសិក្សា៖ <span class="dot-line">{{ $major->degreeLevel->name }}</span>
        ជំនាញសិក្សា៖ <span class="dot-line">{{ $major->major->name }}</span>
        ឆ្នាំសិក្សាទី៖ <span class="dot-line">{{ $registration->year_level }}</span>
    </p>

    <div class="section-title">៣. ព័ត៌មានហិរញ្ញវត្ថុ (Financial Details)</div>
    <table class="fees-table">
        <tr class="fees-header">
            <td>ការពិពណ៌នា (Description)</td>
            <td align="right">ចំនួនទឹកប្រាក់ (Amount)</td>
        </tr>
        <tr>
            <td>តម្លៃសិក្សាសរុប (Base Tuition Fee)</td>
            <td align="right">${{ number_format($registration->total_fee, 2) }}</td>
        </tr>
        @if($registration->scholarship_percentage > 0)
        <tr>
            <td>អាហារូបករណ៍ (Scholarship - {{ number_format($registration->scholarship_percentage, 0) }}%)</td>
            <td align="right" style="color: green;">-${{ number_format($registration->total_fee * ($registration->scholarship_percentage / 100), 2) }}</td>
        </tr>
        @endif
        @if($registration->discount_amount > 0)
        <tr>
            <td>ការបញ្ចុះតម្លៃបន្ថែម (Other Discount)</td>
            <td align="right" style="color: green;">-${{ number_format($registration->discount_amount, 2) }}</td>
        </tr>
        @endif
        <tr style="font-weight: bold; font-size: 15px;">
            <td>តម្លៃសិក្សាត្រូវបង់សរុប (Final Fee Due)</td>
            <td align="right">${{ number_format($registration->final_fee, 2) }}</td>
        </tr>
    </table>

    <p style="margin-top: 15px;">
        ខ្ញុំសូមសន្យាថា នឹងគោរពតាមបទបញ្ជាផ្ទៃក្នុងរបស់សាកលវិទ្យាល័យ និងបង់ថ្លៃសិក្សាឱ្យបានទៀងទាត់តាមការកំណត់។
    </p>
</div>

<table class="footer-table">
    <tr>
        <td class="signature-area">
            <div style="font-family: 'muol'; margin-bottom: 60px;">ស្នាមមេដៃ/ហត្ថលេខាសិស្ស</div>
            <div style="font-weight: bold;">{{ $info->full_name }}</div>
        </td>
        <td class="signature-area">
            <div style="font-style: italic; margin-bottom: 5px;">ធ្វើនៅ ...................., ថ្ងៃទី {{ date('d') }} ខែ {{ date('m') }} ឆ្នាំ {{ date('Y') }}</div>
            <div style="font-family: 'muol'; margin-bottom: 60px;">សាកលវិទ្យាធិការ/តំណាង</div>
            <div style="font-weight: bold; border-top: 1px solid #000; display: inline-block; padding-top: 5px; width: 150px;"></div>
        </td>
    </tr>
</table>

</body>
</html>
