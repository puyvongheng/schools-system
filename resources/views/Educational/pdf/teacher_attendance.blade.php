<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>Teacher Monthly Timesheet</title>
    <style>
        @page {
            margin: 10mm;
        }
        body {
            font-family: 'battambang', sans-serif;
            font-size: 11px;
            color: #111;
            line-height: 1.4;
        }
        .muol { font-family: 'muol', serif; font-weight: bold; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        
        .header-section {
            margin-bottom: 15px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }
        th, td {
            border: 1px solid #000;
            padding: 5px;
            text-align: center;
            vertical-align: middle;
        }
        th {
            background-color: #f6f6f6;
            font-weight: bold;
        }
        
        .dots {
            border-bottom: 1px dotted #111;
            padding: 0 5px;
            display: inline-block;
            min-width: 120px;
        }
        
        .info-cell {
            border: none;
            text-align: left;
            padding: 3px 0;
        }
        .info-table {
            border: none;
            width: 100%;
        }
        .info-table td {
            border: none;
        }
    </style>
</head>
<body>
    <div class="header-section text-center">
        <div class="muol" style="font-size: 16px;">ព្រះរាជាណាចក្រកម្ពុជា</div>
        <div class="muol" style="font-size: 14px;">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
        <div style="margin-top: 10px; text-align: left;">
            <div class="muol" style="font-size: 13px;">សាកលវិទ្យាល័យជាតិមានជ័យ</div>
            <div class="muol" style="font-size: 12px; margin-top: 3px;">ការិយាល័យសិក្សា</div>
        </div>
        
        <div class="muol" style="font-size: 14px; margin-top: 15px;">សម្រង់ម៉ោងគ្រូបង្រៀនប្រចាំខែ {{ $monthKh }} ឆ្នាំ {{ $yearKh }}</div>
        
        <table class="info-table" style="margin-top: 10px;">
            <tr>
                <td width="50%" class="text-left">
                    ឈ្នោះគ្រូបង្រៀន៖ <span class="dots">{{ $teacher->userInformation->full_name_kh }}</span>
                </td>
                <td width="50%" class="text-left">
                    តួនាទី៖ <span class="dots">{{ $teacher->position ?? 'គ្រូបង្រៀន' }}</span>
                </td>
            </tr>
            <tr>
                <td width="50%" class="text-left">
                    កម្រិតសញ្ញាបត្រ៖ <span class="dots">...........................</span>
                </td>
                <td width="50%" class="text-left">
                    លេខទូរស័ព្ទ៖ <span class="dots">{{ $teacher->userInformation->phone }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="text-left">
                    មុខវិជ្ជាបង្រៀន៖ <span class="dots">{{ $attendances->first()?->subject->name ?? '..................' }}</span>
                    ជំនាញ៖ <span class="dots">{{ $attendances->first()?->majorDegreeLevel?->major?->name ?? '..................' }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="text-left">
                    ឆមាសទី៖ <span class="dots">{{ $attendances->first()?->semester->name ?? '.....' }}</span>
                    ឆ្នាំទី៖ <span class="dots">{{ $attendances->first()?->year_level ?? '.....' }}</span>
                    ជំនាន់ទី៖ <span class="dots">{{ $attendances->first()?->generation?->generations ?? '.....' }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="text-left">
                    ឆ្នាំសិក្សា៖ <span class="dots">{{ $attendances->first()?->academicYear?->name ?? '..........' }}</span>
                    វេនសិក្សា៖ <span class="dots">{{ $attendances->first()?->shift?->name_kh ?? ($attendances->first()?->shift?->name ?? '..........') }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="text-left">
                    ប្រភេទបង្រៀន៖ 
                    <span style="display: inline-block; width: 12px; height: 12px; border: 1px solid #000; margin-right: 5px;"></span> ក្នុងថ្នាក់ 
                    <span style="display: inline-block; width: 12px; height: 12px; border: 1px solid #000; margin-left:15px; margin-right: 5px;"></span> ពីចម្ងាយ (Online)
                </td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th width="35">លរ</th>
                <th width="220">ខ្លឹមសារមេរៀន</th>
                <th width="100">ម៉ោងបង្រៀន</th>
                <th width="70">រយៈពេល</th>
                <th width="90">កាលបរិច្ឆេទ</th>
                <th width="110">ហត្ថលេខា</th>
                <th>ផ្សេងៗ</th>
            </tr>
        </thead>
        <tbody>
            @foreach($attendances as $index => $att)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="text-left">{{ $att->lesson_content }}</td>
                    <td>{{ \Carbon\Carbon::parse($att->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($att->end_time)->format('H:i') }}</td>
                    <td>{{ $att->duration_formatted }}</td>
                    <td>{{ $att->attendance_date->format('d/m/Y') }}</td>
                    <td></td>
                    <td>{{ $att->remarks }}</td>
                </tr>
            @endforeach
            
            @for($i = count($attendances); $i < 10; $i++)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td></td><td></td><td></td><td></td><td></td><td></td>
                </tr>
            @endfor
        </tbody>
    </table>

    <table style="border: none; margin-top: 30px;">
        <tr style="border: none;">
            <td width="50%" style="border: none;" class="text-center">
                បង្ហាញការិយាល័យសិក្សា<br>
                ថ្ងៃទី....... ខែ....... ឆ្នាំ២០២...<br>
                <div class="muol" style="margin-top: 40px;">ការិយាល័យសិក្សា</div>
            </td>
            <td width="50%" style="border: none;" class="text-center">
                <br>
                ថ្ងៃទី....... ខែ....... ឆ្នាំ២០២...<br>
                <div class="muol" style="margin-top: 40px;">ហត្ថលេខាគ្រូបង្រៀន</div>
            </td>
        </tr>
    </table>
</body>
</html>
