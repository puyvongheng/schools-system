<!DOCTYPE html>
<html lang="km">

<head>
    <meta charset="UTF-8">
    <title>Transcript</title>
    <style>
        body {
            font-family: 'battambang', sans-serif;
            font-size: 11pt;
            color: #333;
            line-height: 1.5;
        }

        .header-table, .info-table, .score-table {
            width: 100%;
            border-collapse: collapse;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-moul { font-family: 'muol', serif; }

        .info-table td {
            padding: 4px;
        }

        .score-table {
            margin-top: 15px;
        }

        .score-table th, .score-table td {
            border: 1px solid #000;
            padding: 6px;
        }

        .score-table th {
            background-color: #f2f2f2;
            font-weight: bold;
        }

        .year-header {
            background-color: #d9edf7 !important;
            font-weight: bold;
            font-size: 12pt;
        }

        .semester-header {
            background-color: #e8f4f8 !important;
            font-weight: bold;
            font-style: italic;
        }
        
        .summary-box {
            margin-top: 20px;
            border: 1px solid #000;
            padding: 10px;
            width: 50%;
            float: right;
        }
        
        .clearfix::after {
            content: "";
            clear: both;
            display: table;
        }
    </style>
</head>

<body>

    <table class="header-table">
        <tr>
            <td width="30%">
                <div class="text-center font-moul" style="font-size: 14pt; color: #1890ff;">សកលវិទ្យាល័យ</div>
                <div class="text-center" style="font-size: 11pt;">UNIVERSITY NAME</div>
            </td>
            <td width="40%" class="text-center">
                <div class="font-moul" style="font-size: 14pt;">ព្រះរាជាណាចក្រកម្ពុជា</div>
                <div class="font-moul" style="font-size: 12pt;">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
            </td>
            <td width="30%"></td>
        </tr>
    </table>

    <div class="text-center font-moul" style="font-size: 16pt; margin-top: 20px; text-decoration: underline;">
        ព្រឹត្តិបត្រពិន្ទុ (OFFICIAL TRANSCRIPT)
    </div>

    <table class="info-table" style="margin-top: 20px;">
        <tr>
            <td width="15%"><strong>អត្តលេខ (ID):</strong></td>
            <td width="35%">{{ $student['code'] }}</td>
            <td width="20%"><strong>ឯកទេស (Major):</strong></td>
            <td width="30%">{{ $student['major'] }}</td>
        </tr>
        <tr>
            <td><strong>ឈ្មោះ (Khmer):</strong></td>
            <td class="font-moul">{{ $student['name_kh'] }}</td>
            <td><strong>កម្រិត (Degree):</strong></td>
            <td>{{ $student['degree'] }}</td>
        </tr>
        <tr>
            <td><strong>ឈ្មោះ (Latin):</strong></td>
            <td><strong>{{ $student['name_latin'] }}</strong></td>
            <td><strong>ភេទ (Sex):</strong></td>
            <td>{{ $student['gender'] }}</td>
        </tr>
        <tr>
            <td><strong>ថ្ងៃខែឆ្នាំកំណើត (DOB):</strong></td>
            <td>{{ $student['dob'] }}</td>
            <td></td>
            <td></td>
        </tr>
    </table>

    <table class="score-table">
        <thead>
            <tr>
                <th width="5%">ល.រ<br>No.</th>
                <th width="45%">មុខវិជ្ជា<br>Subject</th>
                <th width="10%">ក្រេឌីត<br>Credit</th>
                <th width="15%">ពិន្ទុ<br>Score</th>
                <th width="10%">និទ្ទេស<br>Grade</th>
                <th width="15%">ពិន្ទុរបាយ<br>Num. Grade</th>
            </tr>
        </thead>
        <tbody>
            @if(count($academic_history) > 0)
                @foreach($academic_history as $yearGroup)
                    <tr>
                        <td colspan="6" class="year-header text-center">
                            ឆ្នាំសិក្សា (Academic Year): {{ $yearGroup['year'] }}
                        </td>
                    </tr>
                    @foreach($yearGroup['semesters'] as $semester)
                        <tr>
                            <td colspan="6" class="semester-header">
                                {{ $semester['semester_name'] }}
                            </td>
                        </tr>
                        @foreach($semester['courses'] as $index => $course)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td>{{ $course['subject'] }}</td>
                                <td class="text-center">{{ $course['credits'] }}</td>
                                <td class="text-center">{{ $course['score'] }}</td>
                                <td class="text-center">{{ $course['grade'] }}</td>
                                <td class="text-center">{{ number_format($course['gpa_point'], 2) }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td colspan="2" class="text-right"><strong>សរុប (Semester Total):</strong></td>
                            <td class="text-center"><strong>{{ $semester['credits'] }}</strong></td>
                            <td colspan="2" class="text-right"><strong>មធ្យមភាគ (Semester GPA):</strong></td>
                            <td class="text-center"><strong>{{ number_format($semester['gpa'], 2) }}</strong></td>
                        </tr>
                    @endforeach
                @endforeach
            @else
                <tr>
                    <td colspan="6" class="text-center">គ្មាទិន្នន័យពិន្ទុ (No Score Data)</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="clearfix">
        <table class="summary-box">
            <tr>
                <td width="60%"><strong>ក្រេឌីតសរុប (Total Credits Earned):</strong></td>
                <td width="40%" class="text-right"><strong>{{ $total_credits }}</strong></td>
            </tr>
            <tr>
                <td><strong>មធ្យមភាគសរុប (Cumulative GPA):</strong></td>
                <td class="text-right"><strong>{{ number_format($cum_gpa, 2) }}</strong></td>
            </tr>
        </table>
    </div>

    <table width="100%" style="margin-top: 40px;">
        <tr>
            <td width="50%"></td>
            <td width="50%" class="text-center">
                <div>រាជធានីភ្នំពេញ, ថ្ងៃទី {{ date('d') }} ខែ {{ date('m') }} ឆ្នាំ {{ date('Y') }}</div>
                <br><br><br><br>
                <div class="font-moul">ប្រធានផ្នែកពិន្ទុ (Head of Registrar)</div>
            </td>
        </tr>
    </table>

</body>

</html>
