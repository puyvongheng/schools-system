<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">

<style>

    .card {
        width: 200px;
        height: 220px;
        background: #ffffff;
        border-radius: 0px;
        overflow: hidden;
        position: relative;
        border: 1px solid #d0d7e0;
        padding: 5px;
        margin-top: 10px;
    }

    .card-back {
        margin-top: 5px;
        width: 200px;
        height: 220px;
        background: #ffffff;
        border-radius: 0px;
        overflow: hidden;
        position: relative;
        border: 1px solid #d0d7e0;
        background-image: url('https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT4Gsy0bpSdXQvEQx0kZFCZwnsl58BLD8U-3w&s');
        background-size: 100% 100%;
        background-position: center;
        background-repeat: no-repeat;
        background-blend-mode: overlay;
        background-color: rgba(255,255,255,0.3);
        padding: 5px;
    }

    .top-bar {
        /* background: #e0b300; */
        color: white;
        text-align: center;
        font-family: muol;
        padding: 4px 0;
        font-size: 11px;
    }

    .info { padding: 5px; font-size: 10px; }
    .label { font-family: muol; color: #0B2EA4; font-size: 10px; }
    .barcode-zone { margin-top: 3px; text-align:center; }

</style>

</head>

<body>

@foreach($chunks as $page)

    @foreach($page as $student)

   

<!-- ===================================== -->
<!--               FRONT CARD              -->
<!-- ===================================== -->
@php
    // Define colors per year level
    $yearColors = [
        '1' => '#e0b300', // yellow
        '2' => '#1890ff', // blue
        '3' => '#722ed1', // purple
        '4' => '#fa8c16', // orange
    ];

    $level = $student->latestEnrollment?->year_level ?? '1';
    $topBarColor = $yearColors[$level] ?? '#e0b300'; // fallback color
@endphp


<div class="card" style="margin-top: 20px">
    <div class="top-bar"    style="background: {{ $topBarColor }};">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td style="width:35px; text-align:right; vertical-align:top; padding:0;">
                    <img src="{{ public_path('logo.png') }}"
                        style="width: 28px; height: 28px; border-radius: 50%; object-fit: cover; border: 2px solid #fff;">
                </td>

                <td style="text-align:center; vertical-align:middle; padding:0;">
                    <div style="font-family:muol; font-size:11px; color:#ffffff;">
                        សាកលវិទ្យាល័យជាតិមានជ័យ
                    </div>

                    <div style="font-size:6px; margin-top:-2px; color:#ffffff;">
                        NATIONAL MEANCHEY UNIVERSITY
                    </div>

                    <div style="font-family:TACTENG; font-size:20px; color:#020061; line-height:2px">
                        3
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="info">
        <table style="width:100%; border-collapse:collapse; font-size:10px;">

            <tr>
                <td><span class="label" style="font-size:5px">កូដ៖</span></td>
                <td style="font-size:5px">{{ $student->code }}</td>
            </tr>

            <tr>
                <td><span class="label" style="font-size:5px">ឈ្មោះ៖</span></td>
                <td style="font-size:5px">
                    {{ $student->userInformation->first_name }} {{ $student->userInformation->last_name }}
                </td>
            </tr>

            <tr>
                <td><span class="label" style="font-size:5px">ភេទ៖</span></td>
                <td style="font-size:5px">
                    {{ $student->userInformation->gender == 'male' ? 'ប្រុស' : 'ស្រី' }}
                </td>
            </tr>

            <tr>
                <td><span class="label" style="font-size:5px">ថ្ងៃកំណើត៖</span></td>
                <td style="font-size:5px">{{ $student->userInformation->dob }}</td>
            </tr>

            <tr>
                <td><span class="label" style="font-size:5px">ជំនាញ៖</span></td>
                <td style="font-size:5px">

                    {{-- ❗ FIXED: Use $register for majorPricing --}}
                    {{ $student->latestEnrollment?->major?->name ?? 'N/A' }}
                    <br>
                                    វេនសិក្សារ    {{ $student->latestEnrollment?->shift->name_kh ?? 'N/A' }}
       <br>

                                  ឆ្នាំ      {{ $student->latestEnrollment?->year_level ?? 'N/A' }}
       <br>
          

    {{-- <pre style="font-size:5px; white-space: pre-wrap;">
        {{ json_encode($student->loadMissing([
            'latestEnrollment.major.department.faculty',
            'latestEnrollment.generation',
            'latestEnrollment.shift',
            'school',
            'userInformation'
        ]), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}
    </pre> --}}
                    {{-- Faculty --}}
                    {{ $student->latestEnrollment?->generation->name ?? '' }}   
             </td>
            </tr>


            <tr>
                <td>
                    @if($student->userInformation->avatar)
                        <img src="{{ public_path('storage/'.$student->userInformation->avatar) }}"
                            style="width:50px; height:60px; object-fit:cover;">
                    @else
                        <img src="{{ public_path('logo.png') }}"
                            style="width:50px; height:60px; object-fit:cover;">
                    @endif
                </td>

                <td style="vertical-align:bottom; font-size:4px">
                    សុពលភាព/EXP: 01-ធ្នូ/DEC-2025
                </td>
            </tr>

        </table>
    </div>
</div>

<!-- ===================================== -->
<!--               BACK CARD               -->
<!-- ===================================== -->

<div class="card-back">

    <table style="width:100%; border-collapse:collapse; margin-bottom:4px;">
        <tr>
            <td style="width:35px; text-align:right;">
                <img src="{{ public_path('logo.png') }}"
                    style="width:28px; height:28px; border-radius:50%; object-fit:cover; border:2px solid #fff;">
            </td>

            <td style="text-align:center;">
                <div style="font-family:muol; font-size:11px; color:#0048ff;">
                    សាកលវិទ្យាល័យជាតិមានជ័យ
                </div>

                <div style="font-size:6px; margin-top:-2px; color:#051274;">NATIONAL MEANCHEY UNIVERSITY</div>
                <div style="font-size:6px; margin-top:-2px; color:#220055;">ពុទ្ធ គុណធម៌ នវានុវត្តន៍</div>
                <div style="font-family:TACTENG; font-size:20px; color:#020061;">3</div>
            </td>
        </tr>
    </table>

    <div style="position:absolute; font-size:3px; background:rgba(255,255,255,0.6); border-radius:4px; margin-top:150px;">
        <table style="width:100%; font-size:3px;">
            <tr>
                <td>

                    <table style="width:100%; font-size:3px;">
                        <tr><td>📍</td><td>ភូមិបាណយ សង្កាត់ទឹកថ្លា ក្រុងសិរីសោភ័ណ ខេត្តបន្ទាយមានជ័យ</td></tr>
                        <tr><td>🌐</td><td>www.nmu.edu.kh</td></tr>
                        <tr><td>📘</td><td>NMU - National Meanchey University</td></tr>
                        <tr><td>📞</td><td>088 640 111 / 081 712 752 / 088 999 7870</td></tr>
                        <tr><td>⚠</td><td>ក្នុងករណីបាត់ សូមរាយការណ៍ជូនសាកលវិទ្យាល័យ។</td></tr>
                    </table>

                </td>

                <td>
                    <img src="https://kinsta.com/wp-content/uploads/2019/03/kinsta-qr-code.png"
                        style="width:28px; height:28px; border-radius:50%; border:2px solid #fff;">
                </td>

            </tr>
        </table>
    </div>

</div>

    @endforeach

@endforeach

</body>
</html>
