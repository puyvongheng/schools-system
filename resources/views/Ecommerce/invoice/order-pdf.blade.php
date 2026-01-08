<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #{{ $order->id }}</title>
    <!-- Importing Battambang from Google Fonts for consistency -->
    <link href="https://fonts.googleapis.com/css2?family=Battambang:wght@400;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Battambang', 'Helvetica Neue', 'Helvetica', Helvetica, Arial, sans-serif;
            font-size: 14px;
            color: #333;
            line-height: 1.6;
            margin: 0;
            padding: 0;
            background-color: #f9f9f9; /* Light background for screen */
        }

        /* The main container */
        .invoice-box {
            max-width: 800px;
            margin: auto;
            padding: 30px;
            border: 1px solid #eee;
            background-color: #fff;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
        }

        /* Header Layout using Table (Best for PDF compatibility) */
        .header-table {
            width: 100%;
            margin-bottom: 40px;
        }

        .header-table td {
            vertical-align: top;
        }

        .company-info {
            text-align: left;
        }

        .invoice-details {
            text-align: right;
        }

        .logo-placeholder {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
            text-transform: uppercase;
            margin-bottom: 5px;
            display: inline-block;
        }

        .invoice-title {
            font-size: 32px;
            font-weight: bold;
            color: #2c3e50;
            margin: 0;
        }

        .meta-data {
            color: #777;
            font-size: 12px;
            margin-top: 5px;
        }

        /* Customer Section */
        .section-title {
            font-size: 12px;
            text-transform: uppercase;
            color: #999;
            letter-spacing: 1px;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .address-box {
            margin-bottom: 30px;
        }

        /* Item Table */
        .item-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        .item-table th {
            background-color: #f8f9fa;
            color: #2c3e50;
            font-weight: bold;
            text-align: left;
            padding: 12px 15px;
            border-bottom: 2px solid #ddd;
            font-size: 12px;
            text-transform: uppercase;
        }

        .item-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }

        .item-table tr:last-child td {
            border-bottom: none;
        }

        /* Text Alignments */
        .text-right { text-align: right; }
        .text-center { text-align: center; }

        /* Totals Section */
        .total-section {
            width: 100%;
            border-top: 2px solid #eee;
            padding-top: 20px;
        }
        
        .total-table {
            width: 40%;
            float: right; /* Floats work better in PDF than Flexbox */
            text-align: right;
        }

        .total-row {
            padding: 5px 0;
        }

        .grand-total {
            font-size: 18px;
            font-weight: bold;
            color: #2c3e50;
            margin-top: 10px;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }

        /* Footer */
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 12px;
            color: #aaa;
            clear: both;
        }
    </style>
</head>
<body>

<div class="invoice-box">
    
    <!-- Header Section -->
    <table class="header-table">
        <tr>
            <td class="company-info">
                <!-- Replace with your actual Logo <img> tag -->
                <div class="logo-placeholder">YOUR LOGO</div>
                <br>
                Your Company Name<br>
                123 Street Name, City<br>
                contact@company.com
            </td>
            <td class="invoice-details">
                <h1 class="invoice-title">INVOICE</h1>
                <div class="meta-data">
                    <b>Order ID:</b> #{{ $order->id }}<br>
                    <b>Date:</b> {{ now()->format('d M, Y') }}
                </div>
            </td>
        </tr>
    </table>

    <!-- Billing/Shipping Section -->
    <table width="100%">
        <tr>
            <td width="50%">
                <div class="address-box">
                    <div class="section-title">Bill To</div>
                    <b>{{ $order->user->name }}</b><br>
                    {{ $order->shippingAddress->phone }}<br>
                    {{ $order->shippingAddress->address_line1 }}<br>
                    {{ $order->shippingAddress->city }}
                </div>
            </td>
            <!-- You can duplicate this td for "Ship To" if different -->
        </tr>
    </table>

    <!-- Items Table -->
    <table class="item-table">
        <thead>
            <tr>
                <th width="40%">Product</th>
                <th width="20%">Variant</th>
                <th width="10%" class="text-center">Qty</th>
                <th width="15%" class="text-right">Price</th>
                <th width="15%" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($groupedItems as $group)
                @foreach ($group['variants'] as $v)
                    <tr>
                        <td>
                            <b>{{ $group['product']->name }}</b>
                        </td>
                        <td>{{ $v['variant_name'] }}</td>
                        <td class="text-center">{{ $v['qty'] }}</td>
                        <td class="text-right">${{ number_format($v['price'], 2) }}</td>
                        <td class="text-right"><b>${{ number_format($v['total'], 2) }}</b></td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    <!-- Totals Section -->
    <div class="total-section">
        <table class="total-table">
            <!-- Add Subtotal/Tax rows here if needed -->
            <tr>
                <td><b>Grand Total:</b></td>
                <td class="grand-total">${{ number_format($order->total, 2) }}</td>
            </tr>
        </table>
    </div>

    <!-- Footer / Notes -->
    <div class="footer">
        <p>Thank you for your business!</p>
        <p>If you have any questions about this invoice, please contact support.</p>
    </div>

</div>

</body>
</html>