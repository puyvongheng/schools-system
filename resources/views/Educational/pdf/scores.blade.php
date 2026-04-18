<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: 'battambang';
            font-size: 12px;
            line-height: 1.8;
        }

        /* ===== HEADER ===== */
        .header {
            text-align: center;
            margin-bottom: 15px;
        }

        .school-name {
            font-family: 'muol';
            font-size: 18px;
        }

        .report-title {
            font-family: 'muol';
            font-size: 16px;
            margin-top: 5px;
            text-decoration: underline;
        }

        .meta {
            margin-top: 10px;
            text-align: left;
        }

        /* ===== TABLE ===== */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            border: 1px solid #B9B9B962;
            padding: 6px;
            text-align: center;
            font-size: 11px;
        }

        th {
            background-color: #f2f2f2;
            font-family: 'muol';
            font-size: 11px;
        }

        .text-left {
            text-align: left;
        }

        .total-cell {
            background-color: #e6f7ff;
            font-weight: bold;
            color: #003a8c;
        }

        /* ===== FOOTER / SIGNATURE ===== */
        .signature {
            margin-top: 40px;
            width: 100%;
        }

        .signature-box {
            width: 40%;
            float: right;
            text-align: center;
        }

        .font-muol {
            font-family: 'muol';
        }

        .clear {
            clear: both;
        }
    </style>
</head>
<body>

    <!-- ===== HEADER ===== -->
    <div class="header">
        <div class="school-name">សាកលវិទ្យាល័យជាតិមានជ័យ</div>
        <div class="report-title">របាយការណ៍ពិន្ទុសិស្ស</div>
    </div>

    <!-- ===== META INFO ===== -->
    <table style="border: none; margin-bottom: 10px; text-align: left;">
        <tr>
            <td style="border: none; text-align: left; width: 50%;">
                <span class="font-muol" style="font-size: 11px;">ឆ្នាំសិក្សា៖</span> {{ $academicYear->name ?? '—' }}<br>
                <span class="font-muol" style="font-size: 11px;">ឆមាស៖</span> {{ $semester->name ?? '—' }}<br>
                <span class="font-muol" style="font-size: 11px;">ជំនាញ៖</span> {{ $major->name ?? '—' }}
            </td>
            <td style="border: none; text-align: left; width: 50%;">
                <span class="font-muol" style="font-size: 11px;">ឆ្នាំទី៖</span> {{ $yearLevel ?: 'ទាំងអស់' }}<br>
                <span class="font-muol" style="font-size: 11px;">វេន៖</span> {{ $shift->name ?? '—' }}<br>
                <span class="font-muol" style="font-size: 11px;">មុខវិជ្ជា៖</span> {{ $subject->name ?? '—' }}
            </td>
        </tr>
    </table>


    <!-- ===== TABLE ===== -->
    <table>
        <thead>
            <tr>
                <th width="30">ល.រ</th>
                <th width="80">អត្តលេខ</th>
                <th width="180">គោត្តនាម និងនាម</th>
                <th width="30">ភេទ</th>
                <th width="80">ថ្ងៃខែឆ្នាំកំណើត</th>
                @foreach($scoreTypes as $type)
                    <th>
                        {{ $type->name }}<br>
                        <small>({{ (int)$type->max_score }})</small>
                    </th>
                @endforeach
                <th width="70" class="total-cell">សរុប</th>
                <th width="40">និទ្ទេស</th>
                <th width="60">ចំណាត់ថ្នាក់</th>
            </tr>
        </thead>
        <tbody>
            @foreach($students as $index => $s)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td style="font-family: 'battambang'; font-size: 10px;">{{ $s['code'] }}</td>
                    <td class="text-left" style="padding-left: 10px;">{{ $s['name'] }}</td>
                    <td>{{ $s['gender'] }}</td>
                    <td>{{ $s['dob'] ? date('d/m/Y', strtotime($s['dob'])) : '—' }}</td>
                    
                    @foreach($scoreTypes as $type)
                        <td style="font-weight: bold;">{{ $s['type_' . $type->id] ?? '0' }}</td>
                    @endforeach

                    <td class="total-cell">{{ $s['total'] }}</td>
                    <td style="font-weight: bold;">{{ $s['grade'] }}</td>
                    <td style="font-weight: bold;">{{ $s['rank'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- ===== SIGNATURE ===== -->
    <div class="signature">
        <div class="signature-box">
            <div class="font-muol">បានឃើញ និងពិនិត្យត្រឹមត្រូវ</div>
            <div style="margin-top: 60px;">........................................</div>
            <div style="margin-top: 5px;">ប្រធានដេប៉ាតឺម៉ង់ / គ្រូបង្រៀន</div>
        </div>
        <div class="clear"></div>
    </div>

</body>
</html>
