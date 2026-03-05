<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
    margin: 10mm; /* កំណត់ Margin នៃសន្លឹក PDF ទាំងមូល */
}

        /* កំណត់ Font ឱ្យចំឈ្មោះក្នុង Controller */
        body { 
            font-family: 'battambang', sans-serif; 
            font-size: 11px; 
            color: #333; 
            line-height: 1.4;
width: 100%;

}
        .muol { font-family: 'muol', serif; }
        
        .filter-item { display: inline-block; width: 32%; margin-bottom: 5px; }

        table { width: 100%; border-collapse: collapse; table-layout: fixed; }

        th, td { 
            border: 1px solid #77777798; 
            padding: 6px; 
            text-align: center; 
            vertical-align: middle;
            overflow: hidden;
        }
   
    </style>
</head>
<body>



{{-- ============ HEADER ============ --}}
<div class="header">
    <div style="width: 20%; text-align:center; ">
<img class="UniversityLogo" style="width: 60px" src="{{ public_path('img/logo/logo.png') }}" alt="UniversityLogo">
        <p style="margin-top: 5px;" class="muol">សាកលវិទ្យាល័យជាតិមានជ័យ<br>ការិយាល័យសិក្សា</p>
    </div>


    <div class="title-block"  style="text-align:center;  font-size:14px;" class="muol">
        <p style="   margin-bottom:2px;line-height: 1.5  " >ព្រះរាជាណាចក្រកម្ពុជា</p>
        <p style="  margin-top:0;line-height: 1.5">ជាតិ សាសនា ព្រះមហាក្សត្រ</p>
        <img width="100px" src="https://puyvongheng.github.io/img/Screenshot%202024-11-13%20105603.png" alt="">
        <br><br>

        កាលវិភាគប្រចាំឆមាស{{ $filters['semester_name'] ?? '........'}}/Timetable Semester {{ $filters['semester_name'] ?? '........'}}

        <br>
        ជំនាន់ទី {{ $filters['generation_name'] ?? '........'}}ឆ្នាំទី​​​​​​     {{ $filters['year_level']  ?? '........'}}     {{ $filters['faculty_name'] ?? '........'}}       ឆ្នាំសិក្សា  {{ $filters['academic_year_name'] ?? '........'}}

        <br>ចាប់ផ្តើមពីថ្ងៃសៅរ៍ ៥កើត ខែផល្គុន ឆ្នាំម្សាញ់ សប្តស័ក ព.ស២៥៦៩ ត្រូវនឹងថ្ងៃទី២១ ខែកុម្ភៈ ឆ្នាំ២០២៦ វេនសិក្សា {{ $filters['shift_name'] ?? '........'}}
    </div>
</div>




@if ($filters)
<div class="filters-info text-center">
    <span><strong>ជំនាញ:</strong> {{ $filters['major_name'] ?? '........'}}  - {{ $filters['major_degree_level_name'] ?? '........'}}  </span>
    <br>
    <span><strong>ឆ្នាំ:</strong> {{ $filters['year_level']  ?? '........'}}</span>
    <br>
    <span><strong>ឆ្នាំសិក្សា:</strong> {{ $filters['academic_year_name'] ?? '........'}}</span>
       <br>
    <span><strong>ឆមាស:</strong> {{ $filters['semester_name'] ?? '........'}}</span>
       <br>
    <span><strong>វេនសិក្សា:</strong> {{ $filters['shift_name'] ?? '........'}}</span>
       <br>
    <span><strong>ជំនាន់:</strong> {{ $filters['generation_name'] ?? '........'}}</span>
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




<h3 style="text-align:sart; "class="muol">
    <span><strong>ជំនាញ:</strong> {{ $filters['major_name'] ?? '........'}}  - {{ $filters['major_degree_level_name'] ?? '........'}}  </span>
</h3>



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


<div style="margin-top: 30px; width: 100%; clear: both;">
    
    <div style="float: left; width: 48%; text-align: center; position: relative;">

        <p style="font-family: 'muol', serif; margin: 0;">បានឃើញ និងឯកភាព</p>
        <p style="font-family: 'muol', serif; margin: 0;">ជ. សាកលវិទ្យាធិការ</p>
        <p style="font-family: 'muol', serif; margin: 0;">សាកលវិទ្យាធិការរង</p>
        

    </div>

    <div style="float: right; width: 45%; text-align: center;">


            <p style="margin: 0; line-height: 1.5;">ថ្ងៃអង្គារ ១០រោច ខែផល្គុន ឆ្នាំម្សាញ់</p>
        <p style="margin: 0; line-height: 1.5;">សប្តស័ក ព.ស.២៥៦៩</p>
        <p style="margin: 0; line-height: 1.5;">បន្ទាយមានជ័យ ថ្ងៃទី០៣ ខែកុម្ភៈ ឆ្នាំ២០២៦</p>
        <p style="font-family: 'muol', serif; margin: 5px 0 0 0;">ប្រធានការិយាល័យសិក្សា</p>

        <br><br><br><br>
        <p style="font-family: 'muol', serif; font-size: 14px; margin: 0;">សៅ វុទ្ធី</p>



    


    </div>

    <div style="clear: both;"></div>
</div>


</body>
</html>
