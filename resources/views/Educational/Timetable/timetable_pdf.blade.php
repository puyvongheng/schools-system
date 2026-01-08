<!DOCTYPE html>
<html lang="kh">
<head>
    <meta charset="UTF-8">
    <style>          
      

                body { font-family: 'battambang'; font-size: 12px; color: #333; line-height: 1.6; }
    .muol { font-family: 'muol'; }

    
        .header div {
            text-align: center;
        }
   
        .timetable-container table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

         table { width: 100%; border-collapse: collapse; }
        th, td { border:1px solid #777; padding: 6px; text-align: center; }
        th { background: #f0f0f0; font-weight: bold; }

        table th, table td {
            border: 1px solid #cbd5e1;
            padding: 6px;
            vertical-align: top;
            font-size: 13px;
        }

        th {
            background: #f1f5f9;
            text-align: center;
            font-weight: bold;
        }

        .text-danger {
            color: red;
        }

    </style>
</head>
<body>



{{-- ============ HEADER ============ --}}
<div class="header">
    <div style="width: 20%;">
        {{-- <img class="UniversityLogo" style="width: 60px"src="img/logo/logo.png"alt="UniversityLogo"> --}}
        <p style="margin-top: 5px;" class="muol">សាកលវិទ្យាល័យជាតិមានជ័យ<br>ការិយាល័យសិក្សា</p>
    </div>

    <div class="title-block">
        <p style="text-align:center; font-family:muol; font-size:14px; margin-bottom:2px;line-height: 1.5  " class="muol">ព្រះរាជាណាចក្រកម្ពុជា</p>
        <p style="text-align:center; font-family:muol; font-size:14px; margin-top:0;line-height: 1.5"class="muol">ជាតិ សាសនា ព្រះមហាក្សត្រ</p>
        <img width="100px" src="https://puyvongheng.github.io/img/Screenshot%202024-11-13%20105603.png" alt="">
        <br><br>

     

        {{-- Dynamic filter titles  tacteng--}}
        {{-- @if(!empty($filter['semester']))
            កាលវិភាគប្រចាំឆមាសទី {{ $filter['semester'] }}<br>
        @endif

        @if(!empty($filter['batch']))
            ឆ្នាំទី {{ $filter['batch'] }}
        @endif

        @if(!empty($filter['teacher']))
            សម្រាប់គ្រូ: {{ $filter['teacher'] }}<br>
        @endif

        @if(!empty($filter['room']))
            បន្ទប់: {{ $filter['room'] }}<br>
        @endif

        @if(!empty($filter['year']))
            ឆ្នាំសិក្សា {{ $filter['year'] }} - {{ $filter['year'] + 1 }}<br>
        @endif

        @if(!empty($filter['study_shift']))
            វេនសិក្សា {{ $filter['study_shift'] }}
        @endif --}}
    </div>
</div>


{{-- ======= FACULTY & DEPARTMENT ======== --}}
{{-- 
@if(!empty($faculty) && !empty($department))
    <div style="margin-top: 5px; font-size: 14px;">
        <div>មហាវិទ្យាល័យ: {{ $faculty }}</div>
        <div>ដេប៉ាតេម៉ង: {{ $department }}</div>
    </div>
@endif --}}


{{-- ======= MAJOR ======== --}}
{{-- @if(count($timetables) > 0)
    <h3 style="margin-top: 20px;">
        ជំនាញ: {{ $timetables->first()->major->name ?? '' }}
    </h3>
@endif
 --}}
{{-- <pre style="font-size:11px; background:#f8fafc; padding:10px;">
{{ json_encode($grouped, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}
</pre> --}}

{{-- <pre style="font-size:11px; background:#2D82D7; padding:10px;">
{{ json_encode($timetables, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}
</pre> --}}


@if ($filters)
<div class="filters-info text-center">
    <span><strong>ជំនាញ:</strong> {{ $filters['major_name'] }}</span>
    <br>
    <span><strong>ឆ្នាំសិក្សា:</strong> {{ $filters['academic_year_name'] }}</span>
       <br>
    <span><strong>ឆមាស:</strong> {{ $filters['semester_name'] }}</span>
       <br>
    <span><strong>វេនសិក្សា:</strong> {{ $filters['shift_name'] }}</span>
       <br>
    <span><strong>ជំនាន់:</strong> {{ $filters['generation_name'] }}</span>
</div>
@endif






@php
$daysOfWeek = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];

/* Find visible columns */
$visibleDays = [];
foreach ($daysOfWeek as $day) {
    foreach ($grouped as $row) {
        if (!empty($row['days'][$day])) {
            $visibleDays[] = $day;
            break;
        }
    }
}

/* Find visible rows */
$visibleRows = [];
foreach ($grouped as $time => $row) {
    foreach ($visibleDays as $day) {
        if (!empty($row['days'][$day])) {
            $visibleRows[$time] = $row;
            break;
        }
    }
}
@endphp





<h3 style="text-align:center; "class="muol">កាលវិភាគសិក្សា (Timetable)</h3>


<table>
    <thead>
        <tr>
            <th>ម៉ោងសិក្សា</th>
            @foreach($visibleDays as $day)
                <th>{{ $day }}</th>
            @endforeach
        </tr>
    </thead>

    <tbody>
        @foreach($visibleRows as $time => $days)
            <tr>
                <td>{{ $time }}</td>

                @foreach($visibleDays as $day)
                    <td>
                        @if(!empty($days['days'][$day]))
                            <strong>{{ $days['days'][$day]['subject'] }}</strong><br>
                            {{ $days['days'][$day]['teacher'] }}<br>
                            {{ $days['days'][$day]['room'] }}
                        @endif
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>

</body>
</html>
