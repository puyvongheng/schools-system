<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'battambang'; font-size: 11px; line-height: 1.5; color: #000; }
        
        .nation-header { text-align: center; margin-bottom: 20px; }
        .nation-khmer { font-family: 'muol'; font-size: 14px; }
        .nation-motto { font-family: 'muol'; font-size: 14px; margin-top: 3px; }
        
        .school-info { text-align: center; float: left; width: 30%; font-family: 'muol'; font-size: 11px; line-height: 1.6; }
        .school-logo { width: 60px; height: auto; margin-bottom: 5px; }

        .report-title-section { text-align: center; float: right; width: 70%; font-family: 'battambang'; font-size: 11px; padding-top: 40px; }
        .title-muol { font-family: 'muol'; font-size: 12px; }

        table.data-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        table.data-table th,
        table.data-table td { border: 1px solid #000; padding: 4px; text-align: center; font-size: 10px; vertical-align: middle; }
        table.data-table th { font-family: 'muol'; font-size: 10px; height: 120px; }
        
        .rotated-text { 
            white-space: nowrap;
        }

        .text-left { text-align: left; padding-left: 5px; }
        .font-muol { font-family: 'muol'; }

        .pass-text { color: #000; }
        .fail-text { color: #000; }
        
        .row-fail { background-color: #fce7f3; }
        .bg-yellow { background-color: #fde047; }
        .text-red { color: #dc2626; font-weight: bold; }
    </style>
</head>
<body>

<div class="nation-header">
    <div class="nation-khmer">ព្រះរាជាណាចក្រកម្ពុជា</div>
    <div class="nation-motto">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
    <div><img src="{{ public_path('images/line.png') }}" style="height: 12px; width: 100px; margin-top: 2px;" onerror="this.style.display='none'"></div>
</div>

<div style="width: 100%; clear: both; overflow: hidden; margin-bottom: 10px;">
    <div class="school-info">
        <img src="{{ public_path('assets/nmu_logo.png') }}" class="school-logo" onerror="this.style.display='none'"><br>
        សាកលវិទ្យាល័យជាតិមានជ័យ<br>
        ការិយាល័យសិក្សា
    </div>

    <div class="report-title-section">
        <div class="title-muol">លទ្ធផលប្រឡង {{ $semester->name ?? 'ឆមាស' }} ឆ្នាំទី{{ str_replace(['1','2','3','4','5'], ['១','២','៣','៤','៥'], $yearLevel ?: '១') }}</div>
        <div class="title-muol">ជំនាញ៖ {{ $major->name ?? '..........' }}</div>
        <div class="title-muol">ឆ្នាំសិក្សា {{ $academicYear->name ?? '..........' }}   វេនសិក្សា ({{ $shift->name ?? '..........' }})</div>
    </div>
</div>

<div style="clear: both;"></div>

<table class="data-table">
    <thead>
        <tr>
            <th width="30">ល.រ</th>
            <th width="120">គោត្តនាម-នាម</th>
            <th width="120">អក្សរឡាតាំង</th>
            <th width="30">ភេទ</th>
            <th width="80">ថ្ងៃខែឆ្នាំកំណើត</th>
            @foreach($subjects as $sub)
                <th width="30" text-rotate="90" class="rotated-text">{{ $sub->name }}</th>
            @endforeach
            <th width="40" text-rotate="90" class="rotated-text">ចំណាត់ថ្នាក់</th>
            <th width="40" text-rotate="90" class="rotated-text">លទ្ធផល</th>
            <th width="40" text-rotate="90" class="rotated-text">ផ្សេងៗ</th>
        </tr>
    </thead>
    <tbody>
        @foreach($students as $i => $s)
        <tr>
            <td>{{ str_replace(range(0, 9), ['០','១','២','៣','៤','៥','៦','៧','៨','៩'], $i + 1) }}</td>
            <td class="text-left font-muol">{{ $s['name_kh'] ?? '' }}</td>
            <td class="text-left" style="font-family: Arial, sans-serif;">{{ $s['name_en'] ?? '' }}</td>
            <td>{{ $s['gender'] == 'ប្រុស' ? 'ប្រុស' : 'ស្រី' }}</td>
            <td>{{ $s['dob'] ? str_replace('-', '/', date('d-m-Y', strtotime($s['dob']))) : '' }}</td>
            
            @foreach($subjects as $sub)
                @php
                    $grade = rtrim($s['sub_grade_' . $sub->id] ?? '', '+-');
                    $isFailGrade = $grade == 'F';
                @endphp
                <td class="{{ $isFailGrade ? 'bg-yellow' : '' }}">
                    <strong>{{ $grade !== 'F' && $grade !== '' ? $s['sub_grade_' . $sub->id] : '' }}</strong>
                </td>
            @endforeach
            
            <td class="text-red">{{ $s['rank'] }}</td>
            <td class="font-muol">{{ ($s['is_passing'] ?? false) ? 'ជាប់' : 'ធ្លាក់' }}</td>
            <td>{{ (!($s['is_passing'] ?? true)) ? 'រៀនសង' : '' }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

<!-- ===== SIGNATURE ===== -->
<div style="margin-top: 15px; width: 100%;">
    <div style="width: 40%; float: right; text-align: center;">
        <div class="font-muol">ថ្ងៃ......................ខែ...........ឆ្នាំ............. ព.ស.២៥៦...</div>
        <div>.............................. ថ្ងៃទី.........ខែ..................ឆ្នាំ២០២...</div>
        <div style="margin-top: 10px;" class="font-muol">
            {{ $teacher ? ($teacher->latin_last_name . ' ' . $teacher->latin_first_name) : 'ហត្ថលេខា' }}
        </div>
    </div>
    <div style="clear: both;"></div>
</div>

</body>
</html>
