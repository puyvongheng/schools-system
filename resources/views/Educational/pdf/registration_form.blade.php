<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 40px 65px; }
        body { 
            font-size: 14px; 
            color: #2c3e50;
            line-height: 2.0;
        }
        
        .header-table { width: 100%; border: none; margin-bottom: 5px; }
        .nation-section { text-align: center; vertical-align: top; }
        .nation-title { font-family: 'muol'; font-size: 16px; margin-bottom: 5px; }
        .nation-motto { font-family: 'muol'; font-size: 13px; }
        
        .main-title { 
            text-align: center; 
            font-family: 'muol'; 
            font-size: 20px; 
            color: #1a4d2e; 
            margin: 25px 0 5px 0;
        }
        .academic-header { text-align: center; font-family: 'muol'; font-size: 13px; margin-bottom: 30px; }

        .content-body {
            
             text-align: justify; }
        .dot-line { border-bottom: 1px dotted #333; padding: 0 5px; font-weight: bold; color: #000; }
        
        .photo-container {
            width: 113px;
            height: 151px;
            border: 1px solid #ccc;
            text-align: center;
            overflow: hidden;
            float: right;
        }
        .qr-container {
            text-align: center;
            float: right;
            margin-left: 8px;
            clear: right;
        }
        .qr-label {
            font-size: 9px;
            color: #666;
            margin-top: 2px;
            text-align: center;
        }

        .footer-table { width: 100%; margin-top: 40px; }
        .signature-area { text-align: center; width: 50%; }
        .highlight-year { color: #d35400; font-family: 'battambang'; font-weight: bold; }
    </style>
</head>
<body>

@php
    // Generate QR code
    try {
        $qrUrl  = url('/admin/applicants/' . ($applicant->id ?? ''));
        $qrObj  = new \Mpdf\QrCode\QrCode($qrUrl, 'L');
        $output = new \Mpdf\QrCode\Output\Png();
        $qrPng  = $output->output($qrObj, 80);
        $qrB64  = 'data:image/png;base64,' . base64_encode($qrPng);
    } catch (\Exception $e) {
        $qrB64 = null;
    }

    // Helper function to safely build address string
    function buildAddress($details, $prefix = '') {
        $parts = [];
        if (!empty($details['detail'])) {
            $parts[] = $details['detail'];
        }
        if (!empty($details['village'])) {
            $parts[] = 'ភូមិ' . $details['village'];
        }
        if (!empty($details['commune'])) {
            $parts[] = 'ឃុំ/សង្កាត់' . $details['commune'];
        }
        if (!empty($details['district'])) {
            $parts[] = 'ស្រុក/ខណ្ឌ' . $details['district'];
        }
        if (!empty($details['province'])) {
            $parts[] = 'ខេត្ត/ក្រុង' . $details['province'];
        }
        return !empty($parts) ? implode(' ', $parts) : '---';
    }

    // Get applicant details with null fallback
    $applicantDetails = $applicant->details ?? new \stdClass();
    
    // Build address data
    $pobAddress = buildAddress([
        'detail' => $applicantDetails->pob_address_detail ?? '',
        'village' => $applicantDetails->pob_village ?? '',
        'commune' => $applicantDetails->pob_commune ?? '',
        'district' => $applicantDetails->pob_district ?? '',
        'province' => $applicantDetails->pob_province ?? '',
    ]);

    $currentAddress = buildAddress([
        'detail' => $applicantDetails->current_address_detail ?? '',
        'village' => $applicantDetails->current_village ?? '',
        'commune' => $applicantDetails->current_commune ?? '',
        'province' => $applicantDetails->current_province ?? '',
    ]);

    // Get applicant's full name safely
    $fullName = trim((($applicant->first_name ?? '') . ' ' . ($applicant->last_name ?? '')));
    $fullNameLatin = strtoupper(trim((($applicant->latin_first_name ?? '') . ' ' . ($applicant->latin_last_name ?? ''))));
    $fatherName = trim((($applicantDetails->father_first_name ?? '') . ' ' . ($applicantDetails->father_last_name ?? '')));
    $motherName = trim((($applicantDetails->mother_first_name ?? '') . ' ' . ($applicantDetails->mother_last_name ?? '')));

    // Get shift name
    $shift = $applicant->shift;
    $shiftName = $shift ? ($shift->name_kh ?? '---') : '---';

    // Get degree level and major
    $majorDegreeLevel = $applicant->majorDegreeLevel;
    $degreeLevel = $majorDegreeLevel ? ($majorDegreeLevel->degreeLevel?->name ?? '---') : '---';
    $majorName = $majorDegreeLevel ? ($majorDegreeLevel->major?->name ?? '---') : '---';

    // Academic year
    $academicYear = $applicant->curriculum?->academicYear;
    $academicYearName = $academicYear ? ($academicYear->name ?? '---') : '---';
    $generation = $academicYear ? ($academicYear->generations ?? '---') : '---';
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
                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/1/10/National_Emblem_of_the_Kingdom_of_Cambodia.svg/100px-National_Emblem_of_the_Kingdom_of_Cambodia.svg.png" width="40" alt="National Emblem">
            </div>
        </td>
        <td style="width: 30%; text-align: right; vertical-align: top;">
            {{-- Photo --}}
            <div class="photo-container">
                @php 
                    $photoPath = $applicant->photo ? public_path('storage/' . $applicant->photo) : null;
                    $hasPhoto = $photoPath && file_exists($photoPath);
                @endphp
                @if($hasPhoto)
                    <img src="{{ $photoPath }}" style="width: 113px; height: 151px; object-fit: cover;" alt="Photo">
                @else
                    <div style="line-height: 151px; color: #999; font-size: 11px;">រូបថត 4x6</div>
                @endif
            </div>
        </td>
    </tr>
</table>

<div class="main-title">ពាក្យសុំចុះឈ្មោះចូលរៀន</div>
<div class="academic-header">ឆ្នាំសិក្សា៖ <span class="highlight-year">{{ $academicYearName }}</span> ជំនាន់{{ $generation }}</div>

<div class="content-body">
    <p>
        @if($applicant->gender === 'ស្រី') នាងខ្ញុំឈ្មោះ @else ខ្ញុំបាទឈ្មោះ @endif 
        <span class="dot-line">{{ $fullName ?: '---' }}</span> 
        អក្សរឡាតាំង <span class="dot-line">{{ $fullNameLatin ?: '---' }}</span>
        ភេទ <span class="dot-line">{{ $applicant->gender ?? '---' }}</span> កើតថ្ងៃទី <span class="dot-line">{{ $applicant->dob ?? '---' }}</span>។
    </p>

    <p>
        ទីកន្លែងកំណើត៖ <span class="dot-line">{{ $pobAddress }}</span>។
        សព្វថ្ងៃរស់នៅ <span class="dot-line">{{ $currentAddress }}</span>។
    </p>

    <p>
        មានឪពុកឈ្មោះ <span class="dot-line">{{ $fatherName ?: '---' }}</span> 
        មុខរបរ <span class="dot-line">{{ $applicantDetails->father_job ?? '---' }}</span> 
        និងម្តាយឈ្មោះ <span class="dot-line">{{ $motherName ?: '---' }}</span>
        មុខរបរ <span class="dot-line">{{ $applicantDetails->mother_job ?? '---' }}</span>។ 
        បច្ចុប្បន្ន @if($applicant->gender === 'ស្រី') នាងខ្ញុំ @else ខ្ញុំបាទ @endif មានមុខរបរជា <span class="dot-line">{{ $applicant->job ?? '---' }}</span> 
        លេខទូរស័ព្ទ <span class="dot-line">{{ $applicant->phone ?? '---' }}</span>។
    </p>

    <p style="margin-top: 10px; font-weight: bold; text-decoration: underline;">កម្រិតវប្បធម៌ និងបំណងប្រាថ្នាសិក្សា៖</p>
    <p>
        បានបញ្ចប់ការសិក្សាពីវិទ្យាល័យ <span class="dot-line">{{ $applicantDetails->high_school_name ?? '---' }}</span> 
        ឆ្នាំបញ្ចប់ <span class="dot-line">{{ $applicantDetails->high_school_year ?? '---' }}</span> 
        និទ្ទេស <span class="dot-line">{{ $applicantDetails->diploma_grade ?? '---' }}</span>។
        មានបំណងសុំចូលរៀនកម្រិត <span class="dot-line">{{ $degreeLevel }}</span> 
        ជំនាញ <span class="dot-line">{{ $majorName }}</span> 
        វេនសិក្សា <span class="dot-line">{{ $shiftName }}</span> នៃសាកលវិទ្យាល័យជាតិមានជ័យ។
    </p>

    <p style="margin-top: 15px;">
        សេចក្តីដូចបានរៀបរាប់ខាងលើ @if($applicant->gender === 'ស្រី') នាងខ្ញុំ @else ខ្ញុំបាទ @endif សូមធានាថាព័ត៌មានដែលបានផ្តល់ជូនខាងលើនេះពិតជាត្រឹមត្រូវប្រាកដមែន។
    </p>
</div>

<table class="footer-table">
    <tr>
        <td style="width: 40%; text-align: center; vertical-align: top;">
            <div style="font-family: 'muol'; margin-top: 25px;">មន្ត្រីទទួលពាក្យ</div>
            <div style="margin-top: 65px; color: #999;">(ហត្ថលេខា និងឈ្មោះ)</div>
        </td>
        <td class="signature-area">
            <div style="font-style: italic; margin-bottom: 5px;">ធ្វើនៅ ...................., ថ្ងៃទី {{ date('d') }} ខែ {{ date('m') }} ឆ្នាំ {{ date('Y') }}</div>
            <div style="font-family: 'muol'; margin-bottom: 80px;">ហត្ថលេខា និងឈ្មោះបេក្ខជន</div>
            <div style="font-weight: bold;">{{ $fullName ?: '---' }}</div>
        </td>
    </tr>
</table>

{{-- QR Code below photo --}}
@if($qrB64)
    <div class="qr-container" style="margin-top: 6px;">
        <img src="{{ $qrB64 }}" width="70" height="70" alt="QR Code">
        <div class="qr-label">លេខសម្គាល់ #{{ $applicant->id ?? '---' }}</div>
    </div>
@endif

</body>
</html>
