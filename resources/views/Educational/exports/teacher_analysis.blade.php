@php
    function toKhmerNumber($num) {
        $khmer = ['០','១','២','៣','៤','៥','៦','៧','៨','៩'];
        $english = ['0','1','2','3','4','5','6','7','8','9'];
        return str_replace($english, $khmer, (string)$num);
    }
    
    $allGroups = array_merge($data['studentMatrixGroups'] ?? [], $data['managementMatrixGroups'] ?? []);
@endphp

<table>
@foreach($allGroups as $group)
    @php
        $questionsCount = count($group['questions']);
        if ($questionsCount === 0) continue;
        
        $totalCols = $questionsCount + 2;
    @endphp
    
    <!-- Table Header -->
    <tr>
        <td colspan="{{ $totalCols }}" style="text-align: center; font-weight: bold; font-family: 'Khmer OS Muol Light'; font-size: 14px; background-color: #e2f0d9;">
            ការវាយតម្លៃពីនិស្សិតថ្នាក់បរិញ្ញាបត្រ ឆ្នាំទី........ ឆមាសទី{{ toKhmerNumber($semester) }}
        </td>
    </tr>
    <tr>
        <td colspan="{{ $totalCols }}" style="font-weight: bold; background-color: #e2f0d9;">
            ជូនលោកគ្រូ៖ {{ $data['teacher']['name'] }} &nbsp;&nbsp;&nbsp;&nbsp; {{ $group['title'] }}
        </td>
    </tr>

    <!-- Header rows -->
    <tr>
        <td colspan="{{ $totalCols - 1 }}" style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">
            លក្ខណៈវិនិច្ឆ័យ
        </td>
        <td rowspan="2" style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000; vertical-align: middle;">
            ពិន្ទុ
        </td>
    </tr>
    <tr>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">ល.រ</td>
        @foreach($group['questions'] as $q)
            <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">{{ $q->indexStr }}</td>
        @endforeach
    </tr>

    <!-- Individual Responses -->
    @foreach($group['rows'] as $index => $row)
        <tr>
            <td style="text-align: center; border: 1px solid #000;">{{ toKhmerNumber($index + 1) }}</td>
            @php $rowTotal = 0; @endphp
            @foreach($group['questions'] as $q)
                @php
                    $score = isset($row['scores'][$q->id]) ? $row['scores'][$q->id] : 0;
                    $rowTotal += $score;
                @endphp
                <td style="text-align: center; border: 1px solid #000;">{{ $score > 0 ? $score : '' }}</td>
            @endforeach
            <td style="text-align: center; font-weight: bold; border: 1px solid #000;">{{ $rowTotal }}</td>
        </tr>
    @endforeach

    <!-- Footer Rows -->
    <tr>
        <td style="text-align: center; font-weight: bold; border: 1px solid #000;">សរុបអ្នកវាយតម្លៃ</td>
        @foreach($group['questions'] as $q)
            <td style="text-align: center; font-weight: bold; background-color: #ffff00; border: 1px solid #000;">
                {{ $group['colStats'][$q->id]['total'] }}
            </td>
        @endforeach
        <td style="background-color: #ffff00; border: 1px solid #000;"></td>
    </tr>

    <tr>
        <td style="text-align: center; font-weight: bold; border: 1px solid #000;">ពិន្ទុសរុប</td>
        @foreach($group['questions'] as $q)
            <td style="text-align: center; font-weight: bold; background-color: #ffa500; border: 1px solid #000;">
                {{ $group['colStats'][$q->id]['sum'] }}
            </td>
        @endforeach
        <td style="background-color: #ffa500; border: 1px solid #000;"></td>
    </tr>

    <tr>
        <td style="text-align: center; font-weight: bold; border: 1px solid #000;">មធ្យមភាគ</td>
        @foreach($group['questions'] as $q)
            <td style="text-align: center; font-weight: bold; background-color: #c5e0b4; border: 1px solid #000;">
                {{ number_format($group['colStats'][$q->id]['average'], 2) }}
            </td>
        @endforeach
        <td style="text-align: center; font-weight: bold; background-color: #70ad47; border: 1px solid #000;">
            {{ number_format($group['overallAverage'], 2) }}
        </td>
    </tr>

    <!-- Comments Section (Good Points / Improvements) -->
    <tr></tr>
    <tr>
        <td colspan="{{ floor($totalCols / 2) }}" style="font-weight: bold; text-align: center; background-color: #f2f2f2; border: 1px solid #000;">ចំណុចល្អ</td>
        <td colspan="{{ ceil($totalCols / 2) }}" style="font-weight: bold; text-align: center; background-color: #f2f2f2; border: 1px solid #000;">ចំណុចខ្សោយ</td>
    </tr>
    @foreach($group['rows'] as $row)
        @if(!empty($row['comments']['good_points']) || !empty($row['comments']['improvements']))
        <tr>
            <td colspan="{{ floor($totalCols / 2) }}" style="border: 1px solid #000;">{{ $row['comments']['good_points'] }}</td>
            <td colspan="{{ ceil($totalCols / 2) }}" style="border: 1px solid #000;">{{ $row['comments']['improvements'] }}</td>
        </tr>
        @endif
    @endforeach
    
    <!-- Spacers between groups -->
    <tr></tr>
    <tr></tr>
@endforeach

<!-- Question Legends -->
@php
    $firstStudentGroup = $data['studentMatrixGroups'][0] ?? null;
    $firstManagementGroup = $data['managementMatrixGroups'][0] ?? null;
@endphp

@if($firstStudentGroup && count($firstStudentGroup['questions']) > 0)
    <tr></tr>
    <tr>
        <td colspan="5" style="font-weight: bold; font-family: 'Khmer OS Muol Light'; font-size: 12px; background-color: #e2f0d9; border: 1px solid #000;">
            លក្ខខណ្ឌនិស្សិត (Student Questions)
        </td>
    </tr>
    @foreach($firstStudentGroup['questions'] as $q)
        <tr>
            <td style="text-align: center; font-weight: bold; border: 1px solid #000;">{{ $q->indexStr }}</td>
            <td colspan="4" style="border: 1px solid #000;">{{ $q->question }}</td>
        </tr>
    @endforeach
@endif

@if($firstManagementGroup && count($firstManagementGroup['questions']) > 0)
    <tr></tr>
    <tr>
        <td colspan="5" style="font-weight: bold; font-family: 'Khmer OS Muol Light'; font-size: 12px; background-color: #e2f0d9; border: 1px solid #000;">
            លក្ខខណ្ឌថ្នាក់ដឹកនាំ (Management Questions)
        </td>
    </tr>
    @foreach($firstManagementGroup['questions'] as $q)
        <tr>
            <td style="text-align: center; font-weight: bold; border: 1px solid #000;">{{ $q->indexStr }}</td>
            <td colspan="4" style="border: 1px solid #000;">{{ $q->question }}</td>
        </tr>
    @endforeach
@endif
</table>
