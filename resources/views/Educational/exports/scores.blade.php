<table>
    <thead>
        <tr>
            <th colspan="{{ 8 + count($scoreTypes) }}">ព្រះរាជាណាចក្រកម្ពុជា</th>
        </tr>
        <tr>
            <th colspan="{{ 8 + count($scoreTypes) }}">ជាតិ សាសនា ព្រះមហាក្សត្រ</th>
        </tr>
        <tr>
            <th colspan="{{ 8 + count($scoreTypes) }}">សាកលវិទ្យាល័យជាតិមានជ័យ</th>
        </tr>
        <tr>
            <th colspan="{{ 8 + count($scoreTypes) }}">របាយការណ៍ពិន្ទុសិស្ស</th>
        </tr>
        <tr>
            <th colspan="{{ 8 + count($scoreTypes) }}">
                ឆ្នាំសិក្សា៖ {{ $academicYear->name ?? '—' }} | 
                ឆមាស៖ {{ $semester->name ?? '—' }} | 
                ជំនាញ៖ {{ $major->name ?? '—' }} | 
                ឆ្នាំទី៖ {{ $yearLevel ?: 'ទាំងអស់' }} | 
                វេន៖ {{ $shift->name ?? '—' }} | 
                មុខវិជ្ជា៖ {{ $subject->name ?? '—' }}
            </th>
        </tr>
        <tr>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">ល.រ</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">អត្តលេខ</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">គោត្តនាម និងនាម</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">ភេទ</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">ថ្ងៃខែឆ្នាំកំណើត</th>
            
            <th colspan="{{ count($scoreTypes) }}" style="vertical-align: middle; text-align: center;">ពិន្ទុតាមប្រភេទ</th>
            
            <th rowspan="2" style="vertical-align: middle; text-align: center;">សរុប</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">និទ្ទេស</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center;">ចំណាត់ថ្នាក់</th>
        </tr>
        <tr>
            @foreach($scoreTypes as $type)
                <th style="vertical-align: middle; text-align: center;">
                    {{ $type->name }} ({{ (int) $type->max_score }})
                </th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @php
            $scoreTypesCount = count($scoreTypes);
            $startScoreColIdx = 6; 
            $lastScoreColIdx = $startScoreColIdx + $scoreTypesCount - 1;
            
            $startScoreCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startScoreColIdx);
            $lastScoreCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastScoreColIdx);
            $totalCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastScoreColIdx + 1);
            
            $startRow = 8;
            $endRow = $startRow + count($students) - 1;
            
            $gradeSettings = \App\Models\Educational\Score\ScoreGradeSetting::orderBy('min_score', 'asc')->get();
        @endphp

        @foreach($students as $index => $s)
            @php 
                $rowNum = $startRow + $index; 
                
                // សរុប (Total)
                if ($scoreTypesCount > 0) {
                    $totalFormula = '=SUM('.$startScoreCol.$rowNum.':'.$lastScoreCol.$rowNum.')';
                } else {
                    $totalFormula = '0';
                }

                // និទ្ទេស (Grade)
                $gradeFormula = '""';
                if ($gradeSettings->isNotEmpty()) {
                    $formulaStr = '';
                    $closingBrackets = '';
                    $count = $gradeSettings->count();
                    foreach ($gradeSettings as $i => $gs) {
                        if ($i === $count - 1) {
                            $formulaStr .= '"' . $gs->grade . '"';
                        } else {
                            $nextMinScore = (float)$gradeSettings[$i+1]->min_score;
                            $formulaStr .= 'IF('.$totalCol.$rowNum.'<'. $nextMinScore . ',"' . $gs->grade . '",';
                            $closingBrackets .= ')';
                        }
                    }
                    $gradeFormula = '=' . $formulaStr . $closingBrackets;
                } else {
                    $gradeFormula = '"—"';
                }

                // ចំណាត់ថ្នាក់ (Rank)
                $rankFormula = '=RANK.EQ('.$totalCol.$rowNum.',$'.$totalCol.'$'.$startRow.':$'.$totalCol.'$'.$endRow.',0)';
            @endphp
            <tr>
                <td style="text-align: center;">{{ $index + 1 }}</td>
                <td style="text-align: center;">{{ $s['code'] }}</td>
                <td>{{ $s['name'] }}</td>
                <td style="text-align: center;">{{ $s['gender'] }}</td>
                <td style="text-align: center;">{{ $s['dob'] ? date('d/m/Y', strtotime($s['dob'])) : '—' }}</td>

                @foreach($scoreTypes as $type)
                    <td style="text-align: center;">{{ $s['type_' . $type->id] ?? '0' }}</td>
                @endforeach

                <td style="text-align: center; font-weight: bold;">{{ $totalFormula }}</td>
                <td style="text-align: center; font-weight: bold;">{{ $gradeFormula }}</td>
                <td style="text-align: center; font-weight: bold;">{{ $rankFormula }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
