<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body {
            font-family: 'khmer', sans-serif;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .header h2 {
            margin: 0;
            color: #1e3a8a;
            font-size: 24px;
        }
        .header p {
            margin: 5px 0;
            color: #4b5563;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            table-layout: fixed;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 8px;
            font-size: 11px;
            word-wrap: break-word;
        }
        th {
            background-color: #f3f4f6;
            font-weight: bold;
        }
        .time-col {
            width: 80px;
            text-align: center;
            background-color: #f9fafb;
        }
        .day-header {
            background-color: #2563eb;
            color: white;
            padding: 8px 15px;
            font-weight: bold;
            font-size: 16px;
            border-radius: 4px 4px 0 0;
        }
        .subject {
            font-weight: bold;
            color: #1e3a8a;
            display: block;
            margin-bottom: 4px;
        }
        .teacher {
            font-size: 9px;
            color: #6b7280;
            font-style: italic;
        }
        .available {
            color: #10b981;
            text-align: center;
            font-style: italic;
            font-size: 9px;
        }
    </style>
</head>
<body>
    @php
        function translateDay($day) {
            $map = [
                'Monday' => 'ច័ន្ទ', 'Tuesday' => 'អង្គារ', 'Wednesday' => 'ពុធ',
                'Thursday' => 'ព្រហស្បតិ៍', 'Friday' => 'សុក្រ', 'Saturday' => 'សៅរ៍', 'Sunday' => 'អាទិត្យ',
                'Mon' => 'ច័ន្ទ', 'Tue' => 'អង្គារ', 'Wed' => 'ពុធ',
                'Thu' => 'ព្រហស្បតិ៍', 'Fri' => 'សុក្រ', 'Sat' => 'សៅរ៍', 'Sun' => 'អាទិត្យ'
            ];
            return $map[$day] ?? $day;
        }
    @endphp

    <div class="header">
        <h2>តារាងប្រើប្រាស់បន្ទប់ (Room Usage Table)</h2>
        <p>
            {{ $filters['academic_year_name'] }} - {{ $filters['semester_name'] }} | 
            វេន៖ {{ $filters['shift_name'] }}
        </p>
    </div>

    @foreach($grouped as $dayName => $dayData)
        <div class="day-header">{{ translateDay($dayName) }}</div>
        <table>
            <thead>
                <tr>
                    <th class="time-col">ម៉ោង (Time)</th>
                    @foreach($rooms as $room)
                        <th>{{ $room->name }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($dayData as $timeRange => $timeData)
                    <tr>
                        <td class="time-col">
                            <div style="font-weight: bold; color: #1d4ed8;">{{ $timeData['label'] }}</div>
                            <div style="font-size: 9px; color: #6b7280;">{{ $timeRange }}</div>
                        </td>
                        @foreach($rooms as $room)
                            <td>
                                @if(isset($timeData['rooms'][$room->id]) && $timeData['rooms'][$room->id])
                                    <span class="subject">{{ $timeData['rooms'][$room->id]['subject'] }}</span>
                                    <span class="teacher">គ្រូ៖ {{ $timeData['rooms'][$room->id]['teacher'] }}</span>
                                @else
                                    <div class="available">ទំនេរ</div>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if(!$loop->last)
            <div style="page-break-after: always;"></div>
        @endif
    @endforeach

    <div style="margin-top: 20px; font-size: 10px; color: #9ca3af; text-align: right;">
        បោះពុម្ពនៅថ្ងៃទី៖ {{ date('d/m/Y H:i') }}
    </div>
</body>
</html>
