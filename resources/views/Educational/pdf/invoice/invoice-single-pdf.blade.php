<style>
    /* រៀបចំប្រអប់វិក្កយបត្រទាំងមូល */
    .receipt-box {
        border: 2px solid #1a2a5a;
        padding: 25px;
        color: #1a2a5a;
        background-color: #fff;
        position: relative;
    }

    /* ក្បាលវិក្កយបត្រ */
    .receipt-header {
        border-bottom: 2px solid #1a2a5a;
        padding-bottom: 10px;
        margin-bottom: 20px;
    }

    .school-name {
        font-family: 'muol';
        font-size: 18px;
        color: #1a2a5a;
        margin: 0;
    }

    .receipt-title {
        font-family: 'muol';
        text-align: center;
        font-size: 18px;
        margin: 20px 0;
        text-decoration: underline;
    }

    /* បន្ទាត់សម្រាប់ទិន្នន័យ */
    .input-line {
        border-bottom: 1px dotted #1a2a5a;
        font-weight: bold;
        color: #000;
        padding: 0 5px;
    }

    /* ប្រអប់ធីក (Checkbox) */
    .check-box {
        display: inline-block;
        width: 16px;
        height: 16px;
        border: 1px solid #1a2a5a;
        text-align: center;
        line-height: 14px;
        font-weight: bold;
        font-size: 14px;
        margin-right: 5px;
    }

    .label-text {
        font-size: 13px;
        color: #555;
    }

    /* លេខរៀងវិក្កយបត្រ (No.) */
    .no-text {
        color: #d32f2f;
        font-weight: bold;
        font-size: 14px;
    }
</style>
<div class="receipt-box">
    <table width="100%" class="receipt-header">
        <tr>
            <td width="15%" valign="top">
                @php $logo = public_path('img/logo/logo.png'); @endphp
                @if(file_exists($logo))
                    <img src="{{ $logo }}" width="75">
                @else
                    <div style="width:70px; height:70px; border:1px dashed #ccc;"></div>
                @endif
            </td>
            <td align="center">
                <h1 class="school-name">សាកលវិទ្យាល័យជាតិមានជ័យ</h1>
                <div style="font-weight: bold; font-size: 14px; margin-top: 5px;">NATIONAL MEANCHEY UNIVERSITY</div>
                <div style="font-size: 10px; margin-top: 5px;">សង្កាត់ទឹកថ្លា ក្រុងសិរីសោភ័ណ ខេត្តបន្ទាយមានជ័យ</div>
                <div style="font-size: 10px;">Tel: 078 90 90 77 / 086 630 977</div>
            </td>
            <td width="20%" align="right" valign="top">
                <div class="no-text">
                    No. {{ $payment->id ? str_pad($payment->id, 6, '0', STR_PAD_LEFT) : '......' }}
                </div>
            </td>
        </tr>
    </table>

    <div class="receipt-title">វិក្កយបត្រទទួលប្រាក់ (CASH RECEIPT)</div>

@php
    $reg = $payment->registration;
    $enroll = $payment->enrollment;
    
    $majorName = $enroll?->curriculum?->majorDegreeLevel?->major?->name 
               ?? $reg?->majorDegreeLevel?->major?->name 
               ?? '................';
               
    $degreeName = $enroll?->curriculum?->majorDegreeLevel?->degreeLevel?->name 
                ?? $reg?->majorDegreeLevel?->degreeLevel?->name 
                ?? '';
                
    $academicYear = $enroll?->curriculum?->academicYear?->name 
                  ?? $reg?->academicYear?->name 
                  ?? '................';
                  
    $yearLevel = $enroll?->curriculum?->year_level 
                ?? $reg?->year_level 
                ?? '....';

    $generation = $enroll?->curriculum?->generation?->generations 
                ?? $reg?->academicYear?->generations 
                ?? '....';
@endphp
    <table width="100%" style="line-height: 2.2;">
        <tr>
            <td colspan="3">
                <span class="label-text">ឈ្មោះ (Name):</span>
                <span class="input-line" style="display: inline-block; min-width: 280px;">
                    {{ ($payment->student?->userInformation?->last_name ?? '') . ' ' . ($payment->student?->userInformation?->first_name ?? '') ?: '..........................................' }}
                </span>
                <span class="label-text" style="margin-left:15px;">ភេទ (Sex):</span>
                <span class="input-line" style="display: inline-block; min-width: 50px; text-align: center;">
                    {{ $payment->student?->userInformation?->gender ?? '......' }}
                </span>
                <span class="label-text" style="margin-left:15px;">ថ្ងៃកំណើត:</span>
                <span class="input-line" style="display: inline-block; min-width: 130px; text-align: center;">
                    {{ $payment->student?->userInformation?->dob ?? '..... / ..... / ..........' }}
                </span>

                         <span class="label-text" style="margin-left:15px;">មុខរបរ:</span>
                <span class="input-line" style="display: inline-block; min-width: 130px; text-align: center;">
                    {{ $payment->student?->userInformation?->profession ?? '..... .' }}
                </span>

                
            </td>
        </tr>
        <tr>
            <td colspan="3">
                <span class="label-text">ចំនួន (Amount):</span>
                <span class="input-line" style="display: inline-block; min-width: 160px; color: #d35400; font-size: 15px;">
                    {{ $payment->amount_paid ? '$ ' . number_format($payment->amount_paid, 2) : '..........................' }}
                </span>
                <span class="label-text" style="margin-left:15px;">ដើម្បី (For):</span>
                <span class="input-line" style="display: inline-block; min-width: 130px;">
                    {{ $payment->note ?? 'បង់ថ្លៃសិក្សា' }}
                </span>
                <span class="label-text" style="margin-left:15px;">ឆ្នាំសិក្សា (Year):</span>
                <span class="input-line" style="display: inline-block; min-width: 180px; text-align: center;">
                    {{ $academicYear }}
                </span>
            </td>
        </tr>
        <tr>
            <td width="42%">
                <span class="label-text">ជំនាញ (Major):</span>
                <span class="input-line" style="display: inline-block; min-width: 180px;">
                    {{ $majorName }} ({{ $degreeName }})
                </span>
            </td>
            <td width="28%">
                <span class="label-text">ជំនាន់ (Gen):</span>
                <span class="input-line" style="display: inline-block; min-width: 70px; text-align: center;">
                    {{ $generation }}
                </span>
            </td>
            <td width="30%">
                <span class="label-text">ឆ្នាំទី (Year Level):</span>
                <span class="input-line" style="display: inline-block; min-width: 80px; text-align: center;">
                    {{ $yearLevel }}
                </span>
            </td>
        </tr>
    </table>

    <table width="100%" style="margin-top: 35px;">
        <tr>
            <td width="55%" valign="top">
                <div class="label-text" style="margin-bottom: 10px; font-weight: bold;">បង់ជា (Pay by):</div>
                <div style="margin-bottom: 15px;">
                    <span class="check-box">{{ ($payment->payment_method ?? '') == 'cash' ? '✓' : '' }}</span> សាច់ប្រាក់ (Cash)
                    <span style="margin-left: 35px;"></span>
                    <span class="check-box">{{ ($payment->payment_method ?? '') == 'bank' ? '✓' : '' }}</span> ធនាគារ (By Bank)
                </div>
                <div class="label-text">
                    លេខយោង (Ref No): 
                    <span class="input-line" style="display: inline-block; min-width: 180px;">
                        {{ $payment->transaction_ref ?? '................................' }}
                    </span>
                </div>
            </td>
            <td align="center" valign="top">
                <div style="font-style: italic; font-size: 12px; margin-bottom: 8px; color: #555;">
                    រាជធានីភ្នំពេញ, ថ្ងៃទី {{ $payment->payment_date ? date('d / m / Y', strtotime($payment->payment_date)) : '..... / ..... / ..........' }}
                </div>
                <div style="font-family: 'muol'; font-size: 13px;">ហត្ថលេខាអ្នកទទួល</div>
                <div style="margin-top: 55px;">
                    @if($payment->transaction_ref)
                        <barcode code="{{ $payment->transaction_ref }}" type="C128B" size="0.7" height="0.8" />
                        <div style="font-size: 9px; margin-top: 3px;">{{ $payment->transaction_ref }}</div>
                    @else
                        <div style="height: 50px; border-bottom: 1px dashed #ddd; width: 160px;"></div>
                    @endif
                </div>
            </td>
        </tr>
    </table>
</div>

