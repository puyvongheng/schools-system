<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">

<style>

@font-face {
    font-family: 'battambang';
    src: url("{{ public_path('fonts/KhmerOSbattambang.ttf') }}") format("truetype");
}

@font-face {
    font-family: 'muol';
    src: url("{{ public_path('fonts/MoulRegular.ttf') }}") format("truetype");
}

@font-face {
    font-family: 'tacteng';
    src: url("{{ public_path('fonts/TACTENG.TTF') }}") format("truetype");
}

body {
    font-family: battambang;
    font-size: 12px;
}

.table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}
.table th, .table td {
    border: 1px solid #ccc;
    padding: 6px;
}
.center {
    text-align: center;
}
.right {
    text-align: right;
}

</style>
</head>

<body>

    {{-- dddd

<span style="background-color: yellow;" 
      annot="Highlight" 
      content="Highlighted reason here">
    ការកំណត់អត្ថបទ
</span>


<annotation type="Text" title="Alert" content="ព័ត៌មានសំខាន់!" />

<annotation 
    type="FileAttachment" 
    src="{{ public_path('files/manual.pdf') }}" 
    icon="PushPin" 
    content="មើលឯកសារបន្ថែម"
 />



 <p>
    នេះជាព័ត៌មានសំខាន់  
    <annotation content="សម្គាល់៖ សិស្សនេះត្រូវពិនិត្យព័ត៌មានបន្ថែម" author="System" title="Info" />
</p>


<span style="dottab: 5mm">ឈ្មោះសិស្ស</span>
<span>:</span>

<div style="width:100%; dottab: 4mm;">
    ការបង់ប្រាក់ <span style="float:right;">$120</span>
</div> --}}



<!-- Khmer Nation Header -->
<p style="text-align:center; font-family:muol; font-size:14px;">
    ព្រះរាជាណាចក្រកម្ពុជា
</p>
<p style="text-align:center; font-family:muol; font-size:14px;">
    ជាតិ សាសនា ព្រះមហាក្សត្រ
</p>

       <p style="text-align: center; font-family:muol, 'Moul', sans-serif; font-size: 12px;  line-height: 0.7;">
            <span style="font-family: tacteng; font-size: 40px; color: #D4AF37;">3</span>
            </p>

<!-- School Info -->
<table width="100%" style="border-collapse:collapse;">
<tr>
    <td width="33%" class="center">
        <img src="{{ public_path('logo.png') }}" width="60">
        <p style="font-family:muol; font-size:12px;">សាកលវិទ្យាល័យជាតិមានជ័យ</p>
    </td>
    <td width="33%"></td>
    <td width="33%"></td>
</tr>
</table>

<h3 style="font-family:muol; text-align:center; margin-top:10px;">
    វិក័យបត្របង់ប្រាក់
</h3>


<!-- Student Info -->
<table style="width:100%; margin-top:10px;">
<tr>
    <td><strong>ឈ្មោះសិស្ស៖</strong> {{ $payment->student->userInformation->full_name_kh }}</td>
    <td class="right"><strong>វិក្កយបត្រ #:</strong> {{ $payment->id }}</td>
</tr>
<tr>




    <td><strong>លេខសម្គាល់៖</strong> {{ $payment->student->code }}
            <br>

    <barcode code="{{ $payment->student->code }}" type="C128A" size="0.7" height="0.5"  />
    </td>


    <td class="right"><strong>ថ្ងៃបង់ប្រាក់៖</strong> {{ $payment->payment_date }}</td>
</tr>
<tr>
    <td colspan="2" class="right">
        <!-- Barcode Rendered by mPDF -->
        <barcode code="{{ $payment->transaction_ref }}" type="C128A" size="0.6" height="1.5" />
    </td>
</tr>
</table>

<!-- Payment Table -->
<table class="table">
    <thead>
        <tr>
            <th class="center">ល.រ</th>
            <th>ពិពណ៌នា</th>
            <th class="right">តម្លៃត្រូវបង់</th>
            <th class="right">បានបង់</th>
            <th class="right">នៅសល់</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="center">1</td>
            <td>តម្លៃសិក្សា</td>
            <td class="right">${{ number_format($payment->amount_due,2) }}</td>
            <td class="right">${{ number_format($payment->amount_paid,2) }}</td>
            <td class="right">${{ number_format($payment->balance,2) }}</td>
        </tr>
    </tbody>
</table>



</body>
</html>
