<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>វិក្កយបត្របង់ប្រាក់ទាំងអស់</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Moul&display=swap" rel="stylesheet">


    <style>
        @font-face {
            font-family: 'TACTENG';
            src: url('/fonts/TACTENG.TTF') format('truetype');
        }

        body {
            font-family: 'Khmer OS Battambang', sans-serif;
            background-color: #f9f9f9;
                        font-size: 12px;

        }

        .invoice-box {
            background: #fff;
            padding: 40px 50px;
            border: 0px solid #ddd;
            max-width: 950px;
            margin: 0 auto;
        }

        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }

        .school-header {
            text-align: center;
            margin-bottom: 25px;
        }

        .school-header h2 {
            font-size: 28px;
            margin-bottom: 0;
        }

        .invoice-title {
                         font-family: 'Moul', sans-serif;

            font-size: 12px;

            font-weight: bold;
            text-align: center;
            margin: 25px 0;
        }

        .table th, .table td {
            vertical-align: middle;
        }

        @media print {
            .btn-print { display: none; }
            body { background: white; }
        }

        .summary-box {
            border: 1px solid #ccc;
            border-radius: 6px;
            padding: 10px 15px;
            background: #f7f7f7;
        }
    </style>
</head>
<body>

<div class="invoice-box">

    <!-- School Header -->
    <div class="school-header">


        


<p style="text-align: center; font-family: 'Moul', sans-serif; font-size: 12px;">
  <strong>ព្រះរាជាណាចក្រកម្ពុជា</strong>
</p>



<p style="text-align: center; font-family: 'Moul', sans-serif; font-size: 12px;">
  <strong>ជាតិ សាសនា ព្រះមហាក្សត្រ</strong>
</p>


        <div style="text-align: center;">
        <span style="font-family: TACTENG; font-size: 40px; color: #D4AF37;">3</span>
        </div>

<table style="border-collapse: collapse; width: 100%;" border="0">
  
<tbody>
<tr>
<td style="width: 33.3333%;">

            <div style="text-align: center;">

  <img src="{{ asset('logo.png') }}" 
       alt="School Logo" 
       style="width: 60px; height: auto; margin-bottom: 5px;">
    </div>


<p style="text-align: center;  font-family: 'Moul', sans-serif; font-size: 12px;"><strong>សាកលវិទ្យាល័យជាតិមានជ័យ</strong></p>




</td>


<td style="width: 33.3333%;">
 

</td>
<td style="width: 33.3333%;">&nbsp;</td>
</tr>
</tbody>
</table>



    </div>

  

    <!-- Student Info -->
    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <p class="mb-1"><strong>ឈ្មោះសិស្ស៖</strong> 
                {{ $student->userInformation->first_name ?? '' }} 
                {{ $student->userInformation->last_name ?? '' }}
            </p>
            <p class="mb-1"><strong>លេខសម្គាល់សិស្ស៖</strong> {{ $student->code ?? 'N/A' }}</p>
        </div>

        <div class="text-end">
            <p><strong>ថ្ងៃបោះពុម្ព:</strong> {{ now()->format('d/m/Y H:i') }}</p>
            <p><strong>អ្នកបោះពុម្ព:</strong> {{ Auth::user()->name ?? 'System' }}</p>
        </div>

    </div>

    <div class="invoice-title">វិក្កយបត្របង់ប្រាក់សិក្សាច្រើនដង (Multiple Payments)</div>

    <!-- Payments Table -->
    <table class="table table-bordered">
        <thead class="table-light">
            <tr>
                <th class="text-center">ល.រ</th>
                <th>ថ្ងៃបង់ប្រាក់</th>
                <th>ឆ្នាំសិក្សា</th>
                <th>ជំនាញ</th>
                <th>តម្លៃត្រូវបង់</th>
                <th>បានបង់</th>
                <th>នៅសល់</th>
                <th>វិធីបង់</th>
                <th>ស្ថានភាព</th>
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
                    $total_balance = $p->balance;
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ \Carbon\Carbon::parse($p->payment_date)->format('d/m/Y') }}</td>
                    <td>{{ $p->academicYear->name ?? '-' }}</td>

                    
                    <td>{{ $p->major->name ?? '-' }}


                    </td>
                    <td class="text-end">${{ number_format($p->amount_due, 2) }}</td>
                    <td class="text-end">${{ number_format($p->amount_paid, 2) }}</td>
                    <td class="text-end">${{ number_format($p->balance, 2) }}</td>
                    <td>{{ $p->payment_method ?? '-' }}</td>
                    <td>{{ ucfirst($p->payment_status) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    

    <!-- Summary -->
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="summary-box">
                <p class="mb-1"><strong>ចំនួនការបង់ប្រាក់សរុប៖</strong> {{ count($payments) }}</p>
                <p class="mb-1"><strong>សិស្ស៖</strong> {{ $student->userInformation->first_name ?? '' }} {{ $student->userInformation->last_name ?? '' }}</p>
                <p class="mb-0"><strong>លេខសម្គាល់សិស្ស៖</strong> {{ $student->code ?? '' }}</p>
            </div>
        </div>
        <div class="col-md-6 text-end">
            <div class="summary-box">
                <p class="mb-1"><strong>បានបង់សរុប:</strong> ${{ number_format($total_paid, 2) }}</p>
                <p class="mb-0"><strong>នៅសល់សរុប:</strong> ${{ number_format($total_balance, 2) }}</p>
            </div>
        </div>
    </div>






<!-- 🏫 Program Info -->
@php
    $register = $payments->first()->register ?? null;
@endphp

<div class="summary-box mb-4 mt-4">
    <ul class="list-unstyled mb-0">
        <li><strong>មហាវិទ្យាល័យ៖</strong> 
            {{ $register?->majorPricing?->majorDegreeLevel?->major?->department?->faculty?->name ?? 'មិនទាន់កំណត់' }}
        </li>
        <li><strong>នាយកដ្ឋាន៖</strong> 
            {{ $register?->majorPricing?->majorDegreeLevel?->major?->department?->name ?? 'មិនទាន់កំណត់' }}
        </li>
        <li><strong>ជំនាញ៖</strong> 
            {{ $register?->majorPricing?->majorDegreeLevel?->major?->name ?? 'មិនទាន់កំណត់' }}
        </li>
        <li><strong>កម្រិតសិក្សា៖</strong> 
            {{ $register?->majorPricing?->majorDegreeLevel?->degreeLevel?->name ?? 'មិនទាន់កំណត់' }}
        </li>
        <li><strong>ឆ្នាំសិក្សា៖</strong> 
            {{ $register?->majorPricing?->academicYear?->name ?? 'មិនទាន់កំណត់' }}
        </li>
    </ul>
</div>





    <hr>

    <div class="text-center mt-4">
        <p><em>សូមអរគុណចំពោះការបង់ប្រាក់ ❤️</em></p>
        <button class="btn btn-primary btn-print mt-2" onclick="window.print()">🖨️ បោះពុម្ពវិក្កយបត្រច្រើនដង</button>
    </div>

</div>

</body>
</html>
