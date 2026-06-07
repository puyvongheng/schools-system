<!DOCTYPE html>
<html lang="km">

<head>
    <meta charset="UTF-8">
    <style>
        @page {
            margin: 15px 20px;
        }

        body {
            font-family: 'Khmer OS Battambang', 'Kantumruy_Pro', sans-serif;
            font-size: 10px;
            color: #000;
            line-height: 1.5;
        }

        .moul {
            font-family: 'Moul', 'Khmer OS Muol Light', serif;
        }

        .times {
            font-family: 'Times New Roman', serif;
        }

        .text-center {
            text-align: center;
        }

        .text-bold {
            font-weight: bold;
        }

        table.matrix-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        table.matrix-table th,
        table.matrix-table td {
            border: 0.1pt solid #000;
            padding: 4px;
        }

        /* Header Colors */
        .bg-header {
            background-color: #e2f0d9;
        }

        .bg-total-responses {
            background-color: #ffff00;
        }

        .bg-total-score {
            background-color: #ffa500;
        }

        .bg-average-col {
            background-color: #c5e0b4;
        }

        .bg-average-final {
            background-color: #70ad47;
        }

        .bg-comments {
            background-color: #f2f2f2;
        }
    </style>
</head>

<body>
    @include('Educational.pdf.components.header', [
        'title' => 'របាយការណ៍ការវិភាគគ្រូបង្រៀន',
        'exportedBy' => $exportedBy ?? 'N/A',
        'date' => $date ?? now()->format('d/m/Y'),
    ])

    @php
        function toKhmerNumber($num)
        {
            $khmer = ['០', '១', '២', '៣', '៤', '៥', '៦', '៧', '៨', '៩'];
            $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
            return str_replace($english, $khmer, (string) $num);
        }
        $allGroups = array_merge($data['studentMatrixGroups'] ?? [], $data['managementMatrixGroups'] ?? []);
    @endphp

    @foreach ($allGroups as $group)
        @php
            $questionsCount = count($group['questions']);
            if ($questionsCount === 0) {
                continue;
            }
            $totalCols = $questionsCount + 2;
        @endphp

        <table class="matrix-table">
            <tr>
                <td colspan="{{ $totalCols }}" class="text-center text-bold moul bg-header" style="font-size: 12px;">
                    ការវាយតម្លៃពីនិស្សិតថ្នាក់បរិញ្ញាបត្រ ឆមាសទី{{ toKhmerNumber($semester) }}
                    ឆ្នាំសិក្សា{{ $academicYear }}
                </td>
            </tr>
            <tr>
                <td colspan="{{ $totalCols }}" class="text-bold bg-header">
                    ជូនលោកគ្រូ៖ {{ $data['teacher']['name'] }} &nbsp;&nbsp;&nbsp;&nbsp; {{ $group['title'] }}
                </td>
            </tr>
            <tr>
                <td colspan="{{ $totalCols - 1 }}" class="text-center text-bold bg-header">លក្ខណៈវិនិច្ឆ័យ</td>
                <td rowspan="2" class="text-center text-bold bg-header" style="vertical-align: middle;">ពិន្ទុ</td>
            </tr>
            <tr>
                <td class="text-center text-bold bg-header">ល.រ</td>
                @foreach ($group['questions'] as $q)
                    <td class="text-center text-bold bg-header">{{ $q->code }}</td>
                @endforeach
            </tr>

            <!-- Individual Responses -->
            @foreach ($group['rows'] as $index => $row)
                <tr>
                    <td class="text-center times">{{ toKhmerNumber($index + 1) }}</td>
                    @php $rowTotal = 0; @endphp
                    @foreach ($group['questions'] as $q)
                        @php
                            $score = isset($row['scores'][$q->id]) ? $row['scores'][$q->id] : 0;
                            $rowTotal += $score;
                        @endphp
                        <td class="text-center times">{{ $score > 0 ? $score : '' }}</td>
                    @endforeach
                    <td class="text-center times text-bold">{{ $rowTotal }}</td>
                </tr>
            @endforeach

            <!-- Footer Rows -->
            <tr>
                <td class="text-center text-bold">សរុបអ្នកវាយតម្លៃ</td>
                @foreach ($group['questions'] as $q)
                    <td class="text-center times text-bold bg-total-responses">
                        {{ $group['colStats'][$q->id]['total'] }}</td>
                @endforeach
                <td class="bg-total-responses"></td>
            </tr>

            <tr>
                <td class="text-center text-bold">ពិន្ទុសរុប</td>
                @foreach ($group['questions'] as $q)
                    <td class="text-center times text-bold bg-total-score">{{ $group['colStats'][$q->id]['sum'] }}</td>
                @endforeach
                <td class="bg-total-score"></td>
            </tr>

            <tr>
                <td class="text-center text-bold">មធ្យមភាគ</td>
                @foreach ($group['questions'] as $q)
                    <td class="text-center times text-bold bg-average-col">
                        {{ number_format($group['colStats'][$q->id]['average'], 2) }}</td>
                @endforeach
                <td class="text-center times text-bold bg-average-final">
                    {{ number_format($group['overallAverage'], 2) }}</td>
            </tr>

            <!-- Comments Section -->
            @php
                $hasComments = false;
                foreach ($group['rows'] as $row) {
                    if (!empty($row['comments']['good_points']) || !empty($row['comments']['improvements'])) {
                        $hasComments = true;
                        break;
                    }
                }
            @endphp

            @if ($hasComments)
                <tr>
                    <td colspan="{{ floor($totalCols / 2) }}" class="text-center text-bold bg-comments">ចំណុចល្អ</td>
                    <td colspan="{{ ceil($totalCols / 2) }}" class="text-center text-bold bg-comments">ចំណុចខ្សោយ</td>
                </tr>
                @foreach ($group['rows'] as $row)
                    @if (!empty($row['comments']['good_points']) || !empty($row['comments']['improvements']))
                        <tr>
                            <td colspan="{{ floor($totalCols / 2) }}">{{ $row['comments']['good_points'] }}</td>
                            <td colspan="{{ ceil($totalCols / 2) }}">{{ $row['comments']['improvements'] }}</td>
                        </tr>
                    @endif
                @endforeach
            @endif
        </table>
    @endforeach

    @php
        $firstStudentGroup = $data['studentMatrixGroups'][0] ?? null;
        $firstManagementGroup = $data['managementMatrixGroups'][0] ?? null;
    @endphp

    @if ($firstStudentGroup && count($firstStudentGroup['questions']) > 0)
        <table class="matrix-table" style="margin-top: 20px;">
            <tr>
                <td colspan="2" class="text-center text-bold moul bg-header" style="font-size: 12px;">
                    លក្ខខណ្ឌនិស្សិត (Student Questions)
                </td>
            </tr>
            @foreach ($firstStudentGroup['questions'] as $q)
                <tr>
                    <td class="text-center text-bold" width="10%">{{ $q->code }}</td>
                    <td width="90%">{{ $q->question }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if ($firstManagementGroup && count($firstManagementGroup['questions']) > 0)
        <table class="matrix-table" style="margin-top: 20px;">
            <tr>
                <td colspan="2" class="text-center text-bold moul bg-header" style="font-size: 12px;">
                    លក្ខខណ្ឌថ្នាក់ដឹកនាំ (Management Questions)
                </td>
            </tr>
            @foreach ($firstManagementGroup['questions'] as $q)
                <tr>
                    <td class="text-center text-bold" width="10%">{{ $q->code }}</td>
                    <td width="90%">{{ $q->question }}</td>
                </tr>
            @endforeach
        </table>
    @endif
</body>

</html>
