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
@include('Educational.pdf.components.header', [
    'title' => "កាលវិភាគប្រចាំឆមាស " . ($filters['semester_name'] ?? '........') . " / Timetable Semester " . ($filters['semester_name'] ?? '........'),
])

@component('Educational.pdf.components.info')
    <p style="font-size: 12px; margin-top: 5px;">
        @if(!empty($filters['teacher_name']))
            សាស្ត្រាចារ្យ: {{ $filters['teacher_name'] }} ឆ្នាំសិក្សា {{ $filters['academic_year_name'] ?? '........' }}
        @elseif(!empty($filters['room_name']))
            បន្ទប់សិក្សា: {{ $filters['room_name'] }} ឆ្នាំសិក្សា {{ $filters['academic_year_name'] ?? '........' }}
        @else
            ជំនាន់ទី {{ $filters['generation_name'] ?? '........' }} ឆ្នាំទី {{ $filters['year_level'] ?? '........' }} {{ $filters['faculty_name'] ?? '........' }} ឆ្នាំសិក្សា {{ $filters['academic_year_name'] ?? '........' }}
        @endif
    </p>

    <p style="font-size: 11px; margin-top: 5px;">
        ចាប់ផ្តើមពី វេនសិក្សា {{ $filters['shift_name'] ?? '........' }}
    </p>
@endcomponent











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
                                        @foreach($days['days'][$day] as $item)
                                            <div style="margin-bottom: 8px; @if(!$loop->last) border-bottom: 0.5pt dashed #ccc; padding-bottom: 5px; @endif">
                                                
                                                @if(!empty($filters['show_details']))
                                                <div style="font-size: 8pt; font-weight: bold; color: #1890ff;">
                                                    Gen: {{ $item['generation_name'] ?? '-' }} | Year: {{ $item['year_level'] ?? '-' }}
                                                </div>
                                                <div style="font-size: 8pt; font-weight: bold; margin-bottom: 3px;">
                                                    {{ $item['major_name'] ?? '-' }} ({{ $item['degree_level_name'] ?? '-' }})
                                                </div>
                                                @endif
                                                <table style="width: 100%; font-size: 8pt; border: none !important;">
                                                    <tr style="border: none !important;">
                                                        <td style="width: 45px; color: #666; border: none !important; padding: 0;">Sub:</td>
                                                        <td style="border: none !important; padding: 0; font-weight: bold;">{{ $item['subject'] }}</td>
                                                    </tr>
                                                    <tr style="border: none !important;">
                                                        <td style="color: #666; border: none !important; padding: 0;">Tea:</td>
                                                        <td style="border: none !important; padding: 0;">{{ $item['teacher'] }}</td>
                                                    </tr>
                                                    <tr style="border: none !important;">
                                                        <td style="color: #666; border: none !important; padding: 0;">Room:</td>
                                                        <td style="border: none !important; padding: 0; color: #d32f2f;">{{ $item['room'] }}</td>
                                                    </tr>
                                                </table>
                                            </div>
                                        @endforeach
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
