<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>Timetable</title>

    <style>
     body {
        font-family: 'Battambang', sans-serif;
        font-size: 12px;
        line-height: 1.8;
        color: #1a1a1a;
    }
    .muol { font-family: 'muol', sans-serif; }
    

        .header {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }

        .header div {
            text-align: center;
        }

        .header img.UniversityLogo {
            width: 90px;
            height: auto;
            margin-bottom: 5px;
        }

        .title-block {
            width: 100%;
            text-align: center;
            font-family: 'Moul', serif;
            transform: translateX(-10%);
        }

        .timetable-container table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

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
        <img class="UniversityLogo"
             src="logo.png"
             alt="UniversityLogo">

        <p style="margin-top: 5px;">
            សាកលវិទ្យាល័យជាតិមានជ័យ<br>
            ការិយាល័យសិក្សា
        </p>
    </div>

    <div class="title-block">
        ព្រះរាជាណាចក្រកម្ពុជា<br>
        ជាតិ សាសនា ព្រះមហាក្សត្រ<br>

        <img width="100px"
             src="https://puyvongheng.github.io/img/Screenshot%202024-11-13%20105603.png"
             alt="">

        <br><br>

        {{-- Dynamic filter titles --}}
        @if(!empty($filter['semester']))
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
        @endif
    </div>
</div>


{{-- ======= FACULTY & DEPARTMENT ======== --}}
@if(!empty($faculty) && !empty($department))
    <div style="margin-top: 5px; font-size: 14px;">
        <div>មហាវិទ្យាល័យ: {{ $faculty }}</div>
        <div>ដេប៉ាតេម៉ង: {{ $department }}</div>
    </div>
@endif


{{-- ======= MAJOR ======== --}}
@if(count($timetables) > 0)
    <h3 style="margin-top: 20px;">
        ជំនាញ: {{ $timetables->first()->major->name ?? '' }}
    </h3>
@endif



{{-- ===================== TIMETABLE TABLE ========================== --}}
<div class="timetable-container">

    <table>
        <thead>
        <tr>
            <th>ម៉ោងសិក្សា / Study Time</th>
            <th>ចន្ទ<br>Monday</th>
            <th>អង្គារ<br>Tuesday</th>
            <th>ពុធ<br>Wednesday</th>
            <th>ព្រហស្បតិ៍<br>Thursday</th>
            <th>សុក្រ<br>Friday</th>
            <th>សៅរ៍<br>Saturday</th>
            <th>អាទិត្យ<br>Sunday</th>
        </tr>
        </thead>

        <tbody>

        @foreach($grouped as $timeSlot => $days)
            <tr>
                <td><b>{{ $timeSlot }}</b></td>

                @foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $day)
                    <td>
                        @if(isset($days[$day]))


                        
                            {{-- GENERATION --}}
                            @if(empty($filter['generation']))
                                <div>ជំនាន់: {{ $days[$day]['generation'] }}</div>
                            @endif

                            {{-- BATCH --}}
                            @if(empty($filter['batch']))
                                <div>ឆ្នាំទី: {{ $days[$day]['batch'] }}</div>
                            @endif

                            {{-- MAJOR --}}
                            @if(empty($filter['major']))
                                <div>ជំនាញ: {{ $days[$day]['major'] }}</div>
                            @endif

                            {{-- SUBJECT --}}
                            <div>{{ $days[$day]['subject'] }}</div>

                            {{-- TEACHER --}}
                            <div>{{ $days[$day]['teacher'] }}</div>

                            {{-- ROOM --}}
                            <div>{{ $days[$day]['room'] }}</div>

                        @else
                            <p class="text-danger">free</p>
                        @endif
                    </td>
                @endforeach

            </tr>
        @endforeach

        </tbody>
    </table>

</div>

</body>
</html>
