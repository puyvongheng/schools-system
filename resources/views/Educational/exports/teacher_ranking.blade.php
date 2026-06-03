<table>
    <thead>
        <tr>
            <th colspan="13" style="text-align: center; font-family: 'Khmer OS Muol Light'; font-size: 14px;">ជាតិ សាសនា ព្រះមហាក្សត្រ</th>
        </tr>
        <tr>
            <th colspan="13" style="text-align: left; font-family: 'Khmer OS Muol Light'; font-size: 12px;">សាកលវិទ្យាល័យធនធានមនុស្ស</th>
        </tr>
        <tr>
            <th colspan="13" style="text-align: left; font-family: 'Khmer OS Muol Light'; font-size: 12px;">{{ $faculty }}</th>
        </tr>
        <tr>
            <th colspan="13" style="text-align: center; font-family: 'Khmer OS Muol Light'; font-size: 14px;">លទ្ធផលវាយតម្លៃគ្រូបង្រៀនរបស់{{ $faculty }}</th>
        </tr>
        <tr>
            <th colspan="13" style="text-align: center; font-family: 'Khmer OS Muol Light'; font-size: 12px;">
                ឆមាសទី {{ $semester }} ឆ្នាំសិក្សា {{ $academicYear }}
            </th>
        </tr>
        
        <tr>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">ល.រ</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">ឈ្មោះគ្រូបង្រៀន</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">មុខវិជ្ជា</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">ជំនាន់ទី</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">ឆ្នាំទី</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">ពេលសិក្សា</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">និស្សិត<br>វាយតម្លៃ</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">និស្សិត<br>សរុប</th>
            <th colspan="3" style="vertical-align: middle; text-align: center; background-color: #d9ead3;">ពិន្ទុទទួលបាន</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">និទ្ទេស</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">ចំណាត់<br>ថ្នាក់</th>
        </tr>
        <tr>
            <th style="vertical-align: middle; text-align: center; background-color: #f3f4f6;">និស្សិត</th>
            <th style="vertical-align: middle; text-align: center; background-color: #dbeafe;">ថ្នាក់ដឹកនាំ</th>
            <th style="vertical-align: middle; text-align: center; background-color: #f4cccc;">មធ្យមរួម</th>
        </tr>
    </thead>
    <tbody>
        @foreach($teachers as $index => $teacher)
            <tr>
                <td style="text-align: center;">{{ $index + 1 }}</td>
                <td>{{ $teacher['name'] }}</td>
                <td>{{ $teacher['subject'] }}</td>
                <td style="text-align: center;">{{ $teacher['generation'] }}</td>
                <td style="text-align: center;">{{ $teacher['year_level'] }}</td>
                <td style="text-align: center;">{{ $teacher['study_shift'] }}</td>
                <td style="text-align: center;">{{ $teacher['student_response_count'] }}</td>
                <td style="text-align: center;">{{ $teacher['student_limit'] }}</td>
                
                <td style="text-align: center;">{{ number_format($teacher['student_avg'], 2) }}</td>
                <td style="text-align: center;">{{ number_format($teacher['management_avg'], 2) }}</td>
                <td style="text-align: center; font-weight: bold; color: #0000FF; background-color: #f4cccc;">{{ number_format($teacher['avg_score'], 2) }}</td>
                
                <td style="text-align: center; font-weight: bold; color: {{ $teacher['avg_score'] >= 4 ? '#008000' : ($teacher['avg_score'] >= 3 ? '#0000FF' : '#FF0000') }};">
                    {{ $teacher['grade'] }}
                </td>
                <td style="text-align: center; font-weight: bold;">
                    {{ $teacher['rank'] }}
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
