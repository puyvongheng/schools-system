<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: battambang; font-size: 12px; }
        h2 { font-family: muol; text-align: center; }
        table { width:100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border:1px solid #000; padding:6px; text-align:center; }
        th { font-family: muol; background:#f2f2f2; }
    </style>
</head>
<body>

<h2>របាយការណ៍ពិន្ទុសរុបតាមជំនាញ</h2>

<p>
    <strong>ឆ្នាំសិក្សា៖</strong> {{ $academicYear->name ?? '—' }} <br>
    <strong>ឆមាស៖</strong> {{ $semester->name ?? '—' }} <br>
    <strong>ជំនាញ៖</strong> {{ $major->name ?? '—' }} <br>
    <strong>ឆ្នាំសិក្សា៖</strong> {{ $yearLevel ? 'ឆ្នាំទី '.$yearLevel : 'ទាំងអស់' }} <br>
    <strong>វេន៖</strong> {{ $shift->name_kh ?? '—' }} <br>
    <strong>កាលបរិច្ឆេទ៖</strong> {{ $date }}
</p>

<table>
    <thead>
        <tr>
            <th>ល.រ</th>
            <th>អត្តលេខ</th>
            <th>ឈ្មោះសិស្ស</th>
            <th>ពិន្ទុសរុប</th>
            <th>ចំណាត់ថ្នាក់</th>
        </tr>
    </thead>
    <tbody>
        @foreach($students as $i => $s)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $s['code'] }}</td>
            <td style="text-align:left">{{ $s['name'] }}</td>
            <td>{{ $s['total'] }}</td>
            <td>{{ $s['rank'] }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

</body>
</html>
