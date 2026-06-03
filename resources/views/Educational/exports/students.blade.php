<table>
    <tr>
        <td colspan="8" style="text-align: center; font-weight: bold; font-family: 'Khmer OS Muol Light'; font-size: 16px; background-color: #d9e1f2;">
            បញ្ជីរាយនាមនិស្សិត
        </td>
    </tr>
    <tr>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">ល.រ</td>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">អត្តលេខ</td>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">គោត្តនាម និង នាម</td>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">ឈ្មោះឡាតាំង</td>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">ភេទ</td>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">ថ្ងៃខែឆ្នាំកំណើត</td>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">លេខទូរស័ព្ទ</td>
        <td style="text-align: center; font-weight: bold; background-color: #e2f0d9; border: 1px solid #000;">ផ្សេងៗ</td>
    </tr>

    @foreach($students as $index => $student)
        <tr>
            <td style="text-align: center; border: 1px solid #000;">{{ $index + 1 }}</td>
            <td style="text-align: center; border: 1px solid #000;">{{ $student->code }}</td>
            <td style="border: 1px solid #000;">
                {{ $student->userInformation->last_name ?? '' }} {{ $student->userInformation->first_name ?? '' }}
            </td>
            <td style="text-transform: uppercase; border: 1px solid #000;">
                {{ $student->userInformation->latin_last_name ?? '' }} {{ $student->userInformation->latin_first_name ?? '' }}
            </td>
            <td style="text-align: center; border: 1px solid #000;">
                @php $g = $student->userInformation->gender ?? null; @endphp
                @if($g === 'male')
                    ប្រុស
                @elseif($g === 'female')
                    ស្រី
                @else
                    -
                @endif
            </td>
            <td style="text-align: center; border: 1px solid #000;">
                {{ $student->userInformation->dob ? \Carbon\Carbon::parse($student->userInformation->dob)->format('d/m/Y') : '-' }}
            </td>
            <td style="text-align: center; border: 1px solid #000;">
                {{ $student->userInformation->phone ?? '-' }}
            </td>
            <td style="border: 1px solid #000;"></td>
        </tr>
    @endforeach
</table>
