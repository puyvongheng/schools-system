<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>វិក្កយបត្រ #{{ $payment->id }}</title>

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
            max-width: 850px;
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
            margin: 20px 0;
        }

        .table th, .table td {
            vertical-align: middle;
        }

        @media print {
            .btn-print { display: none; }
            body { background: white; }
        }
    </style>







</head>
<body>


{{-- <pre style="height: 500px; overflow:auto; background:#f8f9fa; padding:10px; border-radius:8px;">
    {{ json_encode($payment, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}
</pre> --}}



<div class="invoice-box">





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

  <img src="{{ asset('logo.jpg') }}" 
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







    <!-- Invoice Header -->
    <div class="d-flex justify-content-between align-items-start mb-4">



        <div>
            <p class="mb-1"><strong>ឈ្មោះសិស្ស៖</strong> 
                {{ $payment->student->userInformation->first_name ?? '' }} 
                {{ $payment->student->userInformation->last_name ?? '' }}
            </p>
            <p class="mb-1"><strong>លេខសម្គាល់សិស្ស៖</strong> {{ $payment->student->code ?? 'N/A' }}</p>


<p><strong>មហាវិទ្យាល័យ៖</strong>
    {{ $payment->register?->majorPricing?->majorDegreeLevel?->major?->department?->faculty?->name ?? 'មិនទាន់កំណត់' }}
</p>
            <p><strong>department៖</strong>
    {{ $payment->register?->majorPricing?->majorDegreeLevel?->major?->department?->name ?? 'មិនទាន់កំណត់' }}
</p>



            <p class="mb-1"><strong>ជំនាញ៖</strong>   
    {{ $payment->register?->majorPricing?->majorDegreeLevel?->major?->name ?? 'មិនទាន់កំណត់' }}

            </p>

            <p><strong>កម្រិតសិក្សា៖</strong>
    {{ $payment->register?->majorPricing?->majorDegreeLevel?->degreeLevel?->name ?? 'មិនទាន់កំណត់' }}
</p>




            <p class="mb-1"><strong>ឆ្នាំសិក្សា៖</strong> 

    {{ $payment->register?->majorPricing?->academicYear?->name ?? 'មិនទាន់កំណត់' }}

            
            </p>

    

        </div>
        <div class="text-end">


            <div style="display: flex; justify-content: center; margin-top: 10px;">
  <svg id="barcode" style="width: 100%; max-width: 200px; height: 70px;"></svg>
</div>
<script>
  document.addEventListener("DOMContentLoaded", function() {
    const invoiceId = "{{ $payment->transaction_ref}}";
    JsBarcode("#barcode", invoiceId, {
      format: "CODE128",        // ប្រភេទ Barcode (សម្រាប់លេខ ឬអក្សរ)
      lineColor: "#000",        // ពណ៌បន្ទាត់
      width: 2,                 // កម្រាស់បន្ទាត់
      height: 30,               // កម្ពស់ Barcode
      displayValue: true,       // បង្ហាញលេខខាងក្រោម
      fontSize: 14,             // ទំហំអក្សរ
      margin: 5                 // ចន្លោះជុំវិញ
    });
  });
</script>



            <p><strong>វិក្កយបត្រ #:</strong> {{ $payment->id }} </p>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>

                {{-- <script src="https://cdn.jsdelivr.net/npm/qrcodejs/qrcode.min.js"></script>
            <div id="qrcode"></div>
                        <script>
  new QRCode(document.getElementById("qrcode"), {
    text: "{{ url('/invoice?student_payment_id=' . $payment->id) }}",
    width: 100,
    height: 100,
  });
</script> --}}




            <p><strong>ថ្ងៃបង់ប្រាក់:</strong> {{ \Carbon\Carbon::parse($payment->payment_date)->format('d/m/Y') }}</p>
            <p><strong>អ្នកបង្កើត:</strong> {{ $payment->created_by ?? '' }}</p>
        </div>
    </div>

    <div class="invoice-title">វិក្កយបត្របង់ប្រាក់សិក្សា (Student Payment Invoice)</div>

    <!-- Table -->
    <table class="table table-bordered">
        <thead class="table-light">
            <tr>
                <th class="text-center">ល.រ</th>
                <th>ពិពណ៌នា</th>
                <th class="text-end">តម្លៃត្រូវបង់</th>
                <th class="text-end">បានបង់</th>
                <th class="text-end">នៅសល់</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center">1</td>
                <td>តម្លៃសិក្សា (Tuition Fee)</td>
                <td class="text-end">${{ number_format($payment->amount_due, 2) }}</td>
                <td class="text-end">${{ number_format($payment->amount_paid, 2) }}</td>
                <td class="text-end">${{ number_format($payment->balance, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <!-- Summary -->
    <div class="row mt-4">
        <div class="col-md-6">
            <p><strong>វិធីសាស្ត្របង់ប្រាក់:</strong> {{ $payment->payment_method ?? 'N/A' }}</p>
            <p><strong>លេខប្រតិបត្តិការ:</strong> {{ $payment->transaction_ref ?? 'N/A' }}</p>

            
            <p><strong>ស្ថានភាពបង់ប្រាក់:</strong> {{ ucfirst($payment->payment_status) }}</p>
<p>
  <strong>ស្ថានភាពបត្តិការ:</strong>
  <span style="color: 
    {{ $payment->verify_status === 'verified' ? 'green' : 
       ($payment->verify_status === 'pending' ? 'orange' : 'red') }}">
    {{ $payment->verify_status ?? 'N/A' }}
  </span>
</p>
        </div>
        <div class="col-md-6 text-end">
            <p><strong>បានបង់សរុប:</strong> ${{ number_format($payment->amount_paid, 2) }}</p>
            <p><strong>នៅសល់សរុប:</strong> ${{ number_format($payment->balance, 2) }}</p>
        </div>
    </div>

    <hr>

    <!-- Footer -->
    <div class="text-center mt-4">
        <p><em>សូមអរគុណចំពោះការបង់ប្រាក់ ❤️</em></p>
        <p>Printed at: {{ now()->format('d/m/Y H:i') }}</p>
        <button class="btn btn-primary btn-print mt-2" onclick="window.print()">🖨️ បោះពុម្ពវិក្កយបត្រ</button>
    </div>

</div>

</body>
</html>
