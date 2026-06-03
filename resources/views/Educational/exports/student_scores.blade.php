@php
    function scoreTotal($student, $scoreTypes) {
        $total = 0;
        foreach ($scoreTypes as $type) {
            $total += $student['scores'][$type->id] ?? 0;
        }
        return number_format($total, 2);
    }
@endphp

<table>
    {{-- Title Row --}}
    <tr>
        <td colspan="{{ count($scoreTypes) + 3 }}" style="text-align: center; font-weight: bold; font-family: 'Khmer OS Muol Light'; font-size: 16px; background-color: #d9e1f2;">
            តារាងពិន្ទុសិស្ស - {{ $subjectName }}
        </td>
    </tr>

    {{-- Header Row --}}
    <tr>
        <td style="text-align: center; font-weight: bold; background-color: #4472c4; color: #ffffff; border: 1px solid #000;">ល.រ</td>
        <td style="text-align: center; font-weight: bold; background-color: #4472c4; color: #ffffff; border: 1px solid #000;">អត្តលេខ</td>
        <td style="text-align: center; font-weight: bold; background-color: #4472c4; color: #ffffff; border: 1px solid #000;">ឈ្មោះសិស្ស</td>
        @foreach($scoreTypes as $type)
            <td style="text-align: center; font-weight: bold; background-color: #4472c4; color: #ffffff; border: 1px solid #000;">
                {{ $type->name }} ({{ $type->max_score }})
            </td>
        @endforeach
        <td style="text-align: center; font-weight: bold; background-color: #70ad47; color: #ffffff; border: 1px solid #000;">សរុប</td>
    </tr>

    {{-- Data Rows --}}
    @foreach($students as $index => $student)
        @php
            $rowBg = $index % 2 === 0 ? '#ffffff' : '#f2f7ff';
        @endphp
        <tr>
            <td style="text-align: center; border: 1px solid #bfbfbf; background-color: {{ $rowBg }};">{{ $index + 1 }}</td>
            <td style="text-align: center; border: 1px solid #bfbfbf; background-color: {{ $rowBg }};">{{ $student['code'] }}</td>
            <td style="border: 1px solid #bfbfbf; background-color: {{ $rowBg }};">{{ $student['full_name'] }}</td>
            @foreach($scoreTypes as $type)
                @php $score = $student['scores'][$type->id] ?? null; @endphp
                <td style="text-align: center; border: 1px solid #bfbfbf; background-color: {{ $rowBg }};">
                    {{ $score !== null ? $score : '-' }}
                </td>
            @endforeach
            <td style="text-align: center; font-weight: bold; border: 1px solid #bfbfbf; background-color: #e2f0d9;">
                {{ scoreTotal($student, $scoreTypes) }}
            </td>
        </tr>
    @endforeach

    {{-- Summary Row --}}
    <tr>
        <td colspan="3" style="text-align: right; font-weight: bold; background-color: #ffd966; border: 1px solid #000;">ចំនួនសិស្សសរុប</td>
        @foreach($scoreTypes as $type)
            <td style="text-align: center; font-weight: bold; background-color: #ffd966; border: 1px solid #000;">
                {{ collect($students)->filter(fn($s) => isset($s['scores'][$type->id]))->count() }} នាក់
            </td>
        @endforeach
        <td style="background-color: #ffd966; border: 1px solid #000;"></td>
    </tr>
</table>
