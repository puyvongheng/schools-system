<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'battambang'; font-size: 11px; line-height: 1.6; }
        .header { text-align: center; margin-bottom: 20px; }
        .school-name { font-family: 'muol'; font-size: 18px; margin-bottom: 5px; }
        .report-title { font-family: 'muol'; font-size: 16px; text-decoration: underline; }
        
        .meta-table { width: 100%; border: none; margin-bottom: 10px; }
        .meta-table td { border: none; text-align: left; padding: 2px; }
        .font-muol { font-family: 'muol'; font-size: 10px; }

        table.data-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.data-table th, table.data-table td { border: 1px solid #B9B9B9; padding: 5px; text-align: center; }
        table.data-table th { font-family: 'muol'; background: #f2f2f2; font-size: 9px; }
        .total-cell { background: #e6f7ff; font-weight: bold; color: #003a8c; }
        .text-left { text-align: left; padding-left: 8px; }
    </style>
</head>
<body>

<div class="header">
    <div class="school-name">សាកលវិទ្យាល័យជាតិមានជ័យ</div>
    <div class="report-title">របាយការណ៍បូកសរុបពិន្ទុតាមជំនាញ</div>
</div>

<table class="meta-table">
    <tr>
        <td width="33%"><span class="font-muol">ឆ្នាំសិក្សា៖</span> {{ $academicYear->name ?? '—' }}</td>
        <td width="33%"><span class="font-muol">ឆមាស៖</span> {{ $semester->name ?? '—' }}</td>
        <td width="33%"><span class="font-muol">ជំនាញ៖</span> {{ $major->name ?? '—' }}</td>
    </tr>
    <tr>
        <td><span class="font-muol">ឆ្នាំទី៖</span> {{ $yearLevel ?: 'ទាំងអស់' }}</td>
        <td><span class="font-muol">វេន៖</span> {{ $shift->name_kh ?? '—' }}</td>
        <td><span class="font-muol">សរុបសិស្ស៖</span> {{ count($students) }} នាក់</td>
    </tr>
</table>

<table class="data-table">
    <thead>
        <tr>
            <th width="30">ល.រ</th>
            <th width="70">អត្តលេខ</th>
            <th width="150">គោត្តនាម និងនាម</th>
            <th width="40">ភេទ</th>
            @foreach($subjects as $sub)
                <th>{{ $sub->name }}</th>
            @endforeach
            <th width="60" class="total-cell">សរុប</th>
            <th width="50">មធ្យម</th>
            <th width="50">ចំណាត់ថ្នាក់</th>
        </tr>
    </thead>
    <tbody>
        @foreach($students as $i => $s)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td style="font-size: 9px;">{{ $s['code'] }}</td>
            <td class="text-left">{{ $s['name'] }}</td>
            <td>{{ $s['gender'] }}</td>
            @foreach($subjects as $sub)
                <td>{{ $s['sub_' . $sub->id] }}</td>
            @endforeach
            <td class="total-cell">{{ $s['total'] }}</td>
            <td style="font-weight: bold;">{{ $s['avg'] }}</td>
            <td style="font-weight: bold;">{{ $s['rank'] }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

<!-- ===== SIGNATURE ===== -->
<div style="margin-top: 30px; width: 100%;">
    <div style="width: 40%; float: right; text-align: center;">
        <div class="font-muol">បានឃើញ និងពិនិត្យត្រឹមត្រូវ</div>
        <div style="margin-top: 50px;">
            <span style="font-family: 'battambang';">........................................</span>
        </div>
        <div style="margin-top: 5px; font-family: 'muol'; font-size: 10px;">
            {{ $teacher ? ($teacher->latin_last_name . ' ' . $teacher->latin_first_name) : 'ប្រធានដេប៉ាតឺម៉ង់ / គ្រូបង្រៀន' }}
        </div>
    </div>
    <div style="clear: both;"></div>
</div>

</body>
</html>
