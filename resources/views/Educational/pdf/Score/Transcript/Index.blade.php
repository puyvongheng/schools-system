<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8" />
    <title>Score Sheet</title>
    <style>
        body { 
            font-family: 'battambang', sans-serif; 
        }
        .header-title {
            text-align: center;
            font-family: 'muol', sans-serif; /* Uses Khmer OS Muol if mapped in mPDF */
            font-size: 16pt;
            margin: 0;
            padding: 0;
        }
        .header-subtitle {
            text-align: center;
            font-size: 12pt;
            margin-top: 5px;
            font-weight: bold;
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            font-size: 11pt; 
            margin-top: 20px;
        }
        
        th, td { 
            border: 1px solid #333; 
            padding: 6px; 
            text-align: center; 
            vertical-align: middle;
        }
        
        th { 
            background-color: #f2f2f2; 
            font-weight: bold;
            height: 40px;
        }
        
        .left { 
            text-align: left; 
            padding-left: 8px; 
        }

        /* Color Coding */
        .grade-A { background-color: #c8e6c9; }
        .grade-B { background-color: #bbdefb; }
        .grade-C { background-color: #fff9c4; }
        .grade-D { background-color: #ffe0b2; }
        .grade-F { background-color: #ffcdd2; }

        .legend {
            margin-top: 30px;
            font-size: 10pt;
        }
        .legend ul {
            list-style: none;
            padding: 0;
        }
        .legend li {
            display: inline-block;
            margin-right: 20px;
        }
    </style>
</head>

<body>

    <div class="header-title">{{ $info['school_name'] }} — វិញ្ញាសា សិស្ស</div>
    <div class="header-subtitle">Score Sheet Example — Academic Year {{ $info['year'] }}</div>


    <table>
    <thead>
        <tr>
            <th>#</th>
            <th>គោត្តនាម-នាម</th>
            <th>Name (Latin)</th>
            <th>Gender</th>
            <th>ID</th>

            @foreach($subjects as $sub)
                <th>{{ $sub->name }}</th>
            @endforeach

            <th>Rank</th>
        </tr>
    </thead>

    <tbody>
        @foreach($students as $student)
            <tr>
                <td>{{ $student['rank'] }}</td>
                <td class="left">{{ $student['name_kh'] }}</td>
                <td class="left">{{ $student['name_latin'] }}</td>
                <td>{{ $student['gender'] }}</td>
                <td>{{ $student['code'] }}</td>

                {{-- Dynamic subject scores --}}
                @foreach($subjects as $subject)
                    @php 
                        $data = $student['grades'][$subject->id] ?? null;
                        $value = $data['val'] ?? '-';
                        $grade = $data['grade'] ?? null;
                        $class = match($grade) {
                            'A' => 'grade-A',
                            'B', 'B+' => 'grade-B',
                            'C', 'C+' => 'grade-C',
                            'D', 'D+', 'E' => 'grade-D',
                            'F' => 'grade-F',
                            default => ''
                        };
                    @endphp

                    <td class="{{ $class }}">{{ $value }}</td>
                @endforeach

                <td>{{ $student['rank'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>


    <div class="legend">
        <h4>កំណត់សម្គាល់ (Grading System):</h4>
        <ul>
            <li><span style="background:#c8e6c9; padding:0 5px; border:1px solid #999;">A</span> (85–100) = Excellent</li>
            <li><span style="background:#bbdefb; padding:0 5px; border:1px solid #999;">B</span> (70–84) = Very Good</li>
            <li><span style="background:#fff9c4; padding:0 5px; border:1px solid #999;">C</span> (50–69) = Good</li>
            <li><span style="background:#ffe0b2; padding:0 5px; border:1px solid #999;">D</span> (40–49) = Fair</li>
            <li><span style="background:#ffcdd2; padding:0 5px; border:1px solid #999;">F</span> (< 40) = Failed</li>
        </ul>
    </div>

    <div style="width: 100%; margin-top: 50px;">
        <table style="border: none;">
            <tr style="border: none;">
                <td style="border: none; text-align: left; width: 40%;">
                    Seen and Approved<br>
                    <b>Director</b>
                </td>
                <td style="border: none; width: 20%;"></td>
                <td style="border: none; text-align: right; width: 40%;">
                    Date: {{ date('d F, Y') }}<br>
                    <b>Prepared By</b>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
