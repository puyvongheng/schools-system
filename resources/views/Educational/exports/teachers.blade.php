<table>
    <tr>
        <td colspan="8" style="text-align: center; font-weight: bold; font-family: 'Khmer OS Muol Light'; font-size: 16px; background-color: #d9e1f2;">
            បញ្ជីរាយនាមគ្រូបង្រៀន
        </td>
    </tr>
    <tr>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">ល.រ</td>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">អត្តលេខ</td>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">គោត្តនាម និង នាម</td>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">ភេទ</td>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">ថ្ងៃខែឆ្នាំកំណើត</td>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">តួនាទី</td>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">លេខទូរស័ព្ទ</td>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">មុខវិជ្ជាបង្រៀន</td>
    </tr>

    @foreach($teachers as $index => $teacher)
        <tr>
            <td style="text-align: center; border: 1px solid #000;">{{ $index + 1 }}</td>
            <td style="text-align: center; border: 1px solid #000;">{{ $teacher->code }}</td>
            <td style="border: 1px solid #000;">
                {{ $teacher->userInformation->last_name ?? '' }} {{ $teacher->userInformation->first_name ?? '' }}
            </td>
            <td style="text-align: center; border: 1px solid #000;">
                @php $g = $teacher->userInformation->gender ?? null; @endphp
                @if($g === 'male')
                    ប្រុស
                @elseif($g === 'female')
                    ស្រី
                @else
                    -
                @endif
            </td>
            <td style="text-align: center; border: 1px solid #000;">
                {{ $teacher->userInformation->dob ? \Carbon\Carbon::parse($teacher->userInformation->dob)->format('d/m/Y') : '-' }}
            </td>
            <td style="text-align: center; border: 1px solid #000;">
                {{ ucfirst(str_replace('_', ' ', $teacher->position instanceof \UnitEnum ? $teacher->position->value : $teacher->position)) }}
            </td>
            <td style="text-align: center; border: 1px solid #000;">
                {{ $teacher->userInformation->phone ?? '-' }}
            </td>
            <td style="border: 1px solid #000;">
                {{ $teacher->subjects->pluck('name')->implode(', ') }}
            </td>
        </tr>
    @endforeach
</table>
