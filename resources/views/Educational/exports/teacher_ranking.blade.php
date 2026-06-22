<table>
    <thead>
        <tr>
            <th colspan="15">ព្រះរាជាណាចក្រកម្ពុជា</th>
        </tr>
        <tr>
            <th colspan="15">ជាតិ សាសនា ព្រះមហាក្សត្រ</th>
        </tr>
        <tr>
            <th colspan="15">សាកលវិទ្យាល័យជាតិមានជ័យ</th>
        </tr>
        <tr>
            <th colspan="15">{{ $faculty }}</th>
        </tr>
        <tr>
            <th colspan="15">
                @if ($faculty)
                    លទ្ធផលវាយតម្លៃគ្រូបង្រៀនរបស់{{ $faculty }}
                @endif


            </th>
        </tr>
        <tr>
            <th colspan="15">ឆមាសទី {{ $semester }} ឆ្នាំសិក្សា {{ $academicYear }}</th>
        </tr>


        <tr style="height: 40px;">
            <th rowspan="2" style="vertical-align: middle; text-align: center;">ល.រ</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">ឈ្មោះគ្រូបង្រៀន</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">មុខវិជ្ជា</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">ជំនាន់ទី</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">ឆ្នាំទី</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">ពេលសិក្សា</th>

            <th colspan="2" style="vertical-align: middle; text-align: center; background-color: #dbeafe;">
                និស្សិត</th>
            <th colspan="2" style="vertical-align: middle; text-align: center; background-color: #dbeafe;">
                ថ្នាក់ដឹកនាំ</th>
            <th colspan="3" style="vertical-align: middle; text-align: center;">ពិន្ទុទទួលបាន</th>

            <th rowspan="2" style="vertical-align: middle; text-align: center;">និទ្ទេស</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">ចំណាត់ថ្នាក់</th>
        </tr>

        <tr style="height: 50px;">
            <th style="vertical-align: middle; text-align: center; background-color: #f3f4f6;">វាយតម្លៃ</th>
            <th style="vertical-align: middle; text-align: center; background-color: #f3f4f6;">សរុប</th>

            <th style="vertical-align: middle; text-align: center; background-color: #f3f4f6;">វាយតម្លៃ</th>
            <th style="vertical-align: middle; text-align: center; background-color: #f3f4f6;">សរុប</th>

            <th style="vertical-align: middle; text-align: center; background-color: #f3f4f6;">និស្សិត</th>
            <th style="vertical-align: middle; text-align: center; background-color: #dbeafe;">ថ្នាក់ដឹកនាំ</th>
            <th style="vertical-align: middle; text-align: center; background-color: #f4cccc;">មធ្យមរួម</th>
        </tr>
    </thead>
    <tbody>

        @php
            // ១. គណនារកជួរដេកចុងក្រោយបង្អស់របស់ទិន្នន័យគ្រូក្នុង Excel (ឧទាហរណ៍៖ បើមានគ្រូ ១០នាក់ គឺចាប់ពីជួរទី ៩ ដល់ ១៨)
            $totalTeachers = count($teachers);
            $startRow = 9;
            $endRow = $startRow + $totalTeachers - 1;
        @endphp


        @foreach ($teachers as $index => $teacher)
            @php
                // គណនាលេខជួរដេក Excel ជាក់ស្ដែង (ដោយសារទិន្នន័យចាប់ផ្ដើមពីជួរដេកទី ៩)
                $rowNum = 9 + $index;
                // ទាញយកមេគុណពី Model មកទុកក្នុង Variable ខ្លីៗដើម្បីងាយស្រួលមើល
                $wStudent = \App\Models\Educational\Evaluation\EvaluationScore::WEIGHT_STUDENT;
                $wManagement = \App\Models\Educational\Evaluation\EvaluationScore::WEIGHT_MANAGEMENT;
                $totalWeight = $wStudent + $wManagement;
                $gradeList = \App\Models\Educational\Evaluation\EvaluationScore::getGradeList();
                // បង្កើតរូបមន្ត Excel Nested IF ដោយស្វ័យប្រវត្តតាមកម្រិតពិន្ទុក្នុង Model
                $excelFormula =
                    'IF(M' .
                    $rowNum .
                    '<' .
                    $gradeList[0]['max'] .
                    ',"' .
                    $gradeList[0]['grade'] .
                    '",' .
                    'IF(M' .
                    $rowNum .
                    '<' .
                    $gradeList[1]['max'] .
                    ',"' .
                    $gradeList[1]['grade'] .
                    '",' .
                    'IF(M' .
                    $rowNum .
                    '<' .
                    $gradeList[2]['max'] .
                    ',"' .
                    $gradeList[2]['grade'] .
                    '",' .
                    'IF(M' .
                    $rowNum .
                    '<' .
                    $gradeList[3]['max'] .
                    ',"' .
                    $gradeList[3]['grade'] .
                    '",' .
                    '"' .
                    $gradeList[4]['grade'] .
                    '"))))';

            @endphp

            <tr>
                <td style="text-align: center;">{{ $index + 1 }}</td>
                <td>{{ $teacher['name'] }}</td>
                <td>{{ $teacher['subject'] }}</td>
                <td style="text-align: center;">{{ $teacher['generation'] }}</td>
                <td style="text-align: center;">{{ $teacher['year_level'] }}</td>
                <td style="text-align: center;">{{ $teacher['study_shift'] }}</td>
                <td style="text-align: center;">{{ $teacher['student_response_count'] }}</td>
                <td style="text-align: center;">{{ $teacher['student_limit'] }}</td>


                <td style="text-align: center;">{{ $teacher['management_response_count'] }}</td>
                <td style="text-align: center;">{{ $teacher['management_limit'] }}</td>

                <td style="text-align: center;">
                    @if(isset($is_combined_export) && $is_combined_export && isset($teacher['sheetName']) && isset($teacher['student_avg_cell']))
                        ='{{ $teacher['sheetName'] }}'!${{ str_replace('$', '', $teacher['student_avg_cell']) }}
                    @else
                        {{ number_format($teacher['student_avg'], 2) }}
                    @endif
                </td>
                <td style="text-align: center;">
                    @if(isset($is_combined_export) && $is_combined_export && isset($teacher['sheetName']) && isset($teacher['management_avg_cell']))
                        ='{{ $teacher['sheetName'] }}'!${{ str_replace('$', '', $teacher['management_avg_cell']) }}
                    @else
                        {{ number_format($teacher['management_avg'], 2) }}
                    @endif
                </td>


                <td style="text-align: center; font-weight: bold; color: #0000FF; background-color: #f4cccc;">
                    <!-- {{ number_format($teacher['avg_score'], 2) }} -->

                    =(K{{ $rowNum }}*{{ $wStudent }}+L{{ $rowNum }}*{{ $wManagement }})/{{ $totalWeight }}


                </td>




                <td
                    style="text-align: center; font-weight: bold; color: {{ $teacher['avg_score'] >= 4 ? '#008000' : ($teacher['avg_score'] >= 3 ? '#0000FF' : '#FF0000') }};">
                    <!-- {{ $teacher['grade'] }} -->
                    ={{ $excelFormula }}
                </td>
                <td style="text-align: center; font-weight: bold;">

                    =RANK(M{{ $rowNum }}, $M${{ $startRow }}:$M${{ $endRow }})

                </td>
            </tr>
        @endforeach
    </tbody>
</table>
