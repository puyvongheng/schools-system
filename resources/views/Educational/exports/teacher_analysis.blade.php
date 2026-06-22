@php
    use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

    $studentGroups = $data['studentMatrixGroups'] ?? [];
    $managementGroups = $data['managementMatrixGroups'] ?? [];
    $maxGroups = max(count($studentGroups), count($managementGroups));
    $maxGroups = max($maxGroups, 1); // Ensure at least 1 group loop runs for empty tables

    $maxSCols = 2; // Default minimum 2 columns (ល.រ and ពិន្ទុ)
    foreach ($studentGroups as $g) {
        $c = count($g && isset($g['questions']) ? $g['questions'] : []);
        if ($c + 2 > $maxSCols) {
            $maxSCols = $c + 2;
        }
    }
    $maxMCols = 2; // Default minimum 2 columns
    foreach ($managementGroups as $g) {
        $c = count($g && isset($g['questions']) ? $g['questions'] : []);
        if ($c + 2 > $maxMCols) {
            $maxMCols = $c + 2;
        }
    }

    $sCols = $maxSCols;
    $mCols = $maxMCols;

    $totalCols = $sCols + 1 + $mCols + 1 + 2 + 1 + 2 + 1 + 2 + 1 + 2;

    $t1StartCol = 1;
    $t2StartCol = $t1StartCol + $sCols + 1;
    $t3StartCol = $t2StartCol + $mCols + 1;
    $t4StartCol = $t3StartCol + 2 + 1;
    $t5StartCol = $t4StartCol + 2 + 1;
    $t6StartCol = $t5StartCol + 2 + 1;

    $currentRow = 4;
    $studentScoreRanges = [];
    $managementScoreRanges = [];
    $totalStudentEvaluators = 0;
    $totalManagementEvaluators = 0;
@endphp

<table>
    <tr>
        <td colspan="{{ $totalCols }}" align="center">ព្រះរាជាណាចក្រកម្ពុជា</td>
    </tr>
    <tr>
        <td colspan="{{ $totalCols }}" align="center"><strong>ជាតិ សាសនា ព្រះមហាក្សត្រ</strong></td>
    </tr>
    <tr>
        <td colspan="{{ $totalCols }}"></td>
    </tr>

    @for ($gIndex = 0; $gIndex < $maxGroups; $gIndex++)
        @php
            $sGroup = $studentGroups[$gIndex] ?? null;
            $mGroup = $managementGroups[$gIndex] ?? null;

            $sQuestions = $sGroup && isset($sGroup['questions']) ? $sGroup['questions'] : [];
            $mQuestions = $mGroup && isset($mGroup['questions']) ? $mGroup['questions'] : [];

            $sQCount = count($sQuestions);
            $mQCount = count($mQuestions);

            $sRows = $sGroup && isset($sGroup['rows']) ? $sGroup['rows'] : [];
            $mRows = $mGroup && isset($mGroup['rows']) ? $mGroup['rows'] : [];

            $totalStudentEvaluators += count($sRows);
            $totalManagementEvaluators += count($mRows);

            $sComments = [];
            foreach ($sRows as $r) {
                if (!empty($r['comments']['good_points']) || !empty($r['comments']['improvements'])) {
                    $sComments[] = $r['comments'];
                }
            }

            $mComments = [];
            foreach ($mRows as $r) {
                if (!empty($r['comments']['good_points']) || !empty($r['comments']['improvements'])) {
                    $mComments[] = $r['comments'];
                }
            }

            $maxDataRows = max(count($sRows), count($mRows), count($sComments), count($mComments));
            if ($gIndex === 0) {
                $maxDataRows = max($maxDataRows, $sQCount, $mQCount);
            }
            if ($maxDataRows === 0) {
                $maxDataRows = 1;
            }

            $startDataRow = $currentRow + 4;
            $sDataEndRow = $startDataRow + max(count($sRows) - 1, 0);
            $mDataEndRow = $startDataRow + max(count($mRows) - 1, 0);

            $hasSData = count($sRows) > 0;
            $hasMData = count($mRows) > 0;

            $sTotalColStr = Coordinate::stringFromColumnIndex($t1StartCol + $sQCount + 1);
            $mTotalColStr = Coordinate::stringFromColumnIndex($t2StartCol + $mQCount + 1);

            if ($hasSData) {
                $studentScoreRanges[] = "{$sTotalColStr}{$startDataRow}:{$sTotalColStr}{$sDataEndRow}";
            }
            if ($hasMData) {
                $managementScoreRanges[] = "{$mTotalColStr}{$startDataRow}:{$mTotalColStr}{$mDataEndRow}";
            }
        @endphp

        {{-- Row 1: Table Headers --}}
        <tr>
            @if ($sCols > 0)
                <td colspan="{{ $sCols }}"><strong>ការវាយតម្លៃពីនិស្សិតថ្នាក់បរិញ្ញាបត្រ ឆ្នាំទី........
                        ឆមាសទី{{ $semester }}</strong></td>
                <td></td>
            @endif
            @if ($mCols > 0)
                <td colspan="{{ $mCols }}"><strong>ការវាយតម្លៃពីថ្នាក់គ្រប់គ្រង</strong></td>
                <td></td>
            @endif
            <td colspan="2"><strong>មតិយោបល់និស្សិត</strong></td>
            <td></td>
            <td colspan="2"><strong>មតិយោបល់ថ្នាក់ដឹកនាំ</strong></td>
            <td></td>
            @if ($gIndex === 0)
                <td colspan="2"><strong>លក្ខណៈវិនិច្ឆ័យនិស្សិត</strong></td>
                <td></td>
                <td colspan="2"><strong>លក្ខណៈវិនិច្ឆ័យថ្នាក់ដឹកនាំ</strong></td>
            @else
                <td colspan="5"></td>
            @endif
        </tr>

        {{-- Row 2: Table Subheaders --}}
        <tr>
            @if ($sCols > 0)
                <td colspan="{{ $sCols }}">ជូនលោកគ្រូ៖ {{ $data['teacher']['name'] ?? '' }}
                    &nbsp;&nbsp;&nbsp;&nbsp; {{ $sGroup['title'] ?? '' }}</td>
                <td></td>
            @endif
            @if ($mCols > 0)
                <td colspan="{{ $mCols }}">ជូនលោកគ្រូ៖ {{ $data['teacher']['name'] ?? '' }}
                    &nbsp;&nbsp;&nbsp;&nbsp; {{ $mGroup['title'] ?? '' }}</td>
                <td></td>
            @endif
            <td colspan="11"></td>
        </tr>

        {{-- Row 3a: Column Headers Top --}}
        <tr>
            @if ($sCols > 0)
                <td rowspan="2" style="background-color: #E2EFDA; vertical-align: middle; text-align: center;">
                    <strong>ល.រ</strong>
                </td>
                @if ($sQCount > 0)
                    <td colspan="{{ $sQCount }}" style="background-color: #E2EFDA; text-align: center;">
                        <strong>លក្ខណៈវិនិច្ឆ័យ</strong>
                    </td>
                @endif
                @for ($c = $sQCount; $c < $sCols - 2; $c++)
                    <td rowspan="2" style="background-color: #E2EFDA;"></td>
                @endfor
                <td rowspan="2" style="background-color: #E2EFDA; vertical-align: middle; text-align: center;">
                    <strong>ពិន្ទុ</strong>
                </td>
                <td rowspan="2"></td>
            @endif

            @if ($mCols > 0)
                <td rowspan="2" style="background-color: #E2EFDA; vertical-align: middle; text-align: center;">
                    <strong>ល.រ</strong>
                </td>
                @if ($mQCount > 0)
                    <td colspan="{{ $mQCount }}" style="background-color: #E2EFDA; text-align: center;">
                        <strong>លក្ខណៈវិនិច្ឆ័យ</strong>
                    </td>
                @endif
                @for ($c = $mQCount; $c < $mCols - 2; $c++)
                    <td rowspan="2" style="background-color: #E2EFDA;"></td>
                @endfor
                <td rowspan="2" style="background-color: #E2EFDA; vertical-align: middle; text-align: center;">
                    <strong>ពិន្ទុ</strong>
                </td>
                <td rowspan="2"></td>
            @endif

            <td rowspan="2" style="background-color: #E2EFDA; vertical-align: middle; text-align: center;">
                <strong>សូមរៀបរាប់ចំណុចល្អ</strong>
            </td>
            <td rowspan="2" style="background-color: #E2EFDA; vertical-align: middle; text-align: center;">
                <strong>សូមរៀបរាប់ចំណុចខ្វះខាត</strong>
            </td>
            <td rowspan="2"></td>

            <td rowspan="2" style="background-color: #E2EFDA; vertical-align: middle; text-align: center;">
                <strong>សូមរៀបរាប់ចំណុចល្អ</strong>
            </td>
            <td rowspan="2" style="background-color: #E2EFDA; vertical-align: middle; text-align: center;">
                <strong>សូមរៀបរាប់ចំណុចខ្វះខាត</strong>
            </td>
            <td rowspan="2"></td>

            @if ($gIndex === 0)
                <td rowspan="2" style="background-color: #E2EFDA; vertical-align: middle; text-align: center;">
                    <strong>ល.រ</strong>
                </td>
                <td rowspan="2" style="background-color: #E2EFDA; vertical-align: middle; text-align: center;">
                    <strong>ខ្លឹមសារ</strong>
                </td>
                <td rowspan="2"></td>
                <td rowspan="2" style="background-color: #E2EFDA; vertical-align: middle; text-align: center;">
                    <strong>ល.រ</strong>
                </td>
                <td rowspan="2" style="background-color: #E2EFDA; vertical-align: middle; text-align: center;">
                    <strong>ខ្លឹមសារ</strong>
                </td>
            @else
                <td colspan="5" rowspan="2"></td>
            @endif
        </tr>

        {{-- Row 3b: Column Headers Bottom --}}
        <tr>
            @if ($sCols > 0)
                @foreach ($sQuestions as $q)
                    <td style="background-color: #E2EFDA; text-align: center;">
                        <strong>{{ $q['code'] ?? ($q->code ?? ($q['indexStr'] ?? '')) }}</strong>
                    </td>
                @endforeach
            @endif

            @if ($mCols > 0)
                @foreach ($mQuestions as $q)
                    <td style="background-color: #E2EFDA; text-align: center;">
                        <strong>{{ $q['code'] ?? ($q->code ?? ($q['indexStr'] ?? '')) }}</strong>
                    </td>
                @endforeach
            @endif
        </tr>

        {{-- Rows 4 to (4+maxDataRows-1): Data Rows --}}
        @for ($i = 0; $i < $maxDataRows; $i++)
            @php $currentDataRow = $startDataRow + $i; @endphp
            <tr>
                {{-- T1: Student Scores --}}
                @if ($sCols > 0)
                    @if ($i < count($sRows))
                        <td>{{ $i + 1 }}</td>
                        @php $sStartSumCol = Coordinate::stringFromColumnIndex($t1StartCol + 1); @endphp
                        @foreach ($sQuestions as $qIndex => $q)
                            @php
                                $qId = $q['id'] ?? $q->id;
                                $score = $sRows[$i]['scores'][$qId] ?? 0;
                            @endphp
                            <td>{{ $score > 0 ? $score : '' }}</td>
                        @endforeach
                        @for ($c = $sQCount; $c < $sCols - 2; $c++)
                            <td></td>
                        @endfor
                        @php $sEndSumCol = Coordinate::stringFromColumnIndex($t1StartCol + $sQCount); @endphp
                        <td>{!! $sQCount > 0
                            ? "=IFERROR(ROUND(AVERAGE({$sStartSumCol}{$currentDataRow}:{$sEndSumCol}{$currentDataRow}), 2), 0)"
                            : '' !!}</td>
                    @else
                        @for ($c = 0; $c < $sCols; $c++)
                            <td></td>
                        @endfor
                    @endif
                    <td></td> {{-- Spacer --}}
                @endif

                {{-- T2: Management Scores --}}
                @if ($mCols > 0)
                    @if ($i < count($mRows))
                        <td>{{ $i + 1 }}</td>
                        @php $mStartSumCol = Coordinate::stringFromColumnIndex($t2StartCol + 1); @endphp
                        @foreach ($mQuestions as $qIndex => $q)
                            @php
                                $qId = $q['id'] ?? $q->id;
                                $score = $mRows[$i]['scores'][$qId] ?? 0;
                            @endphp
                            <td>{{ $score > 0 ? $score : '' }}</td>
                        @endforeach
                        @for ($c = $mQCount; $c < $mCols - 2; $c++)
                            <td></td>
                        @endfor
                        @php $mEndSumCol = Coordinate::stringFromColumnIndex($t2StartCol + $mQCount); @endphp
                        <td>{!! $mQCount > 0
                            ? "=IFERROR(ROUND(AVERAGE({$mStartSumCol}{$currentDataRow}:{$mEndSumCol}{$currentDataRow}), 2), 0)"
                            : '' !!}</td>
                    @else
                        @for ($c = 0; $c < $mCols; $c++)
                            <td></td>
                        @endfor
                    @endif
                    <td></td> {{-- Spacer --}}
                @endif

                {{-- T3: Student Comments --}}
                @if ($i < count($sComments))
                    <td>{{ $sComments[$i]['good_points'] ?? '' }}</td>
                    <td>{{ $sComments[$i]['improvements'] ?? '' }}</td>
                @else
                    <td></td>
                    <td></td>
                @endif
                <td></td> {{-- Spacer --}}

                {{-- T4: Management Comments --}}
                @if ($i < count($mComments))
                    <td>{{ $mComments[$i]['good_points'] ?? '' }}</td>
                    <td>{{ $mComments[$i]['improvements'] ?? '' }}</td>
                @else
                    <td></td>
                    <td></td>
                @endif
                <td></td> {{-- Spacer --}}

                {{-- T5 & T6: Criteria (only in first group) --}}
                @if ($gIndex === 0)
                    @if ($i < count($sQuestions))
                        <td>{{ $sQuestions[$i]['code'] ?? ($sQuestions[$i]->code ?? '') }}</td>
                        <td>{{ $sQuestions[$i]['question'] ?? ($sQuestions[$i]->question ?? '') }}</td>
                    @else
                        <td></td>
                        <td></td>
                    @endif
                    <td></td> {{-- Spacer --}}

                    @if ($i < count($mQuestions))
                        <td>{{ $mQuestions[$i]['code'] ?? ($mQuestions[$i]->code ?? '') }}</td>
                        <td>{{ $mQuestions[$i]['question'] ?? ($mQuestions[$i]->question ?? '') }}</td>
                    @else
                        <td></td>
                        <td></td>
                    @endif
                @else
                    <td colspan="5"></td>
                @endif

            </tr>
        @endfor

        @php
            $khmerNumerals = [1 => '១', 2 => '២', 3 => '៣', 4 => '៤', 5 => '៥'];
        @endphp

        {{-- Score Counts 1 to 5 (Yellow) --}}
        @for ($score = 1; $score <= 5; $score++)
            <tr>
                @if ($sCols > 0)
                    <td style="background-color: #FFFF00;">{{ $khmerNumerals[$score] }} ពិន្ទុ</td>
                    @foreach ($sQuestions as $qIndex => $q)
                        @php $colStr = Coordinate::stringFromColumnIndex($t1StartCol + 1 + $qIndex); @endphp
                        <td style="background-color: #FFFF00;">{!! $hasSData ? "=COUNTIF({$colStr}{$startDataRow}:{$colStr}{$sDataEndRow}, {$score})" : '0' !!}</td>
                    @endforeach
                    @for ($c = $sQCount; $c < $sCols - 2; $c++)
                        <td style="background-color: #FFFF00;"></td>
                    @endfor
                    <td style="background-color: #FFFF00;"></td>
                    <td></td>
                @endif

                @if ($mCols > 0)
                    <td style="background-color: #FFFF00;">{{ $khmerNumerals[$score] }} ពិន្ទុ</td>
                    @foreach ($mQuestions as $qIndex => $q)
                        @php $colStr = Coordinate::stringFromColumnIndex($t2StartCol + 1 + $qIndex); @endphp
                        <td style="background-color: #FFFF00;">{!! $hasMData ? "=COUNTIF({$colStr}{$startDataRow}:{$colStr}{$mDataEndRow}, {$score})" : '0' !!}</td>
                    @endforeach
                    @for ($c = $mQCount; $c < $mCols - 2; $c++)
                        <td style="background-color: #FFFF00;"></td>
                    @endfor
                    <td style="background-color: #FFFF00;"></td>
                    <td></td>
                @endif

                <td colspan="11"></td>
            </tr>
        @endfor

        {{-- Total Evaluators (Orange) --}}
        <tr>
            @if ($sCols > 0)
                <td style="background-color: #FFC000;">សរុបអ្នកវាយតម្លៃ</td>
                @foreach ($sQuestions as $qIndex => $q)
                    @php $colStr = Coordinate::stringFromColumnIndex($t1StartCol + 1 + $qIndex); @endphp
                    <td style="background-color: #FFC000;">{!! $hasSData ? "=COUNT({$colStr}{$startDataRow}:{$colStr}{$sDataEndRow})" : '0' !!}</td>
                @endforeach
                @for ($c = $sQCount; $c < $sCols - 2; $c++)
                    <td style="background-color: #FFC000;"></td>
                @endfor
                <td style="background-color: #FFC000;"></td>
                <td></td>
            @endif

            @if ($mCols > 0)
                <td style="background-color: #FFC000;">សរុបអ្នកវាយតម្លៃ</td>
                @foreach ($mQuestions as $qIndex => $q)
                    @php $colStr = Coordinate::stringFromColumnIndex($t2StartCol + 1 + $qIndex); @endphp
                    <td style="background-color: #FFC000;">{!! $hasMData ? "=COUNT({$colStr}{$startDataRow}:{$colStr}{$mDataEndRow})" : '0' !!}</td>
                @endforeach
                @for ($c = $mQCount; $c < $mCols - 2; $c++)
                    <td style="background-color: #FFC000;"></td>
                @endfor
                <td style="background-color: #FFC000;"></td>
                <td></td>
            @endif

            <td colspan="11"></td>
        </tr>

        {{-- Average (Green) --}}
        <tr>
            @if ($sCols > 0)
                <td style="background-color: #C6E0B4;">មធ្យមភាគ</td>
                @foreach ($sQuestions as $qIndex => $q)
                    @php $colStr = Coordinate::stringFromColumnIndex($t1StartCol + 1 + $qIndex); @endphp
                    <td style="background-color: #C6E0B4;">{!! $hasSData ? "=IFERROR(ROUND(AVERAGE({$colStr}{$startDataRow}:{$colStr}{$sDataEndRow}), 2), 0)" : '0' !!}</td>
                @endforeach
                @for ($c = $sQCount; $c < $sCols - 2; $c++)
                    <td style="background-color: #C6E0B4;"></td>
                @endfor
                <td style="background-color: #C6E0B4;">{!! $hasSData
                    ? "=IFERROR(ROUND(AVERAGE({$sTotalColStr}{$startDataRow}:{$sTotalColStr}{$sDataEndRow}), 2), 0)"
                    : '0' !!}</td>
                <td></td>
            @endif

            @if ($mCols > 0)
                <td style="background-color: #C6E0B4;">មធ្យមភាគ</td>
                @foreach ($mQuestions as $qIndex => $q)
                    @php $colStr = Coordinate::stringFromColumnIndex($t2StartCol + 1 + $qIndex); @endphp
                    <td style="background-color: #C6E0B4;">{!! $hasMData ? "=IFERROR(ROUND(AVERAGE({$colStr}{$startDataRow}:{$colStr}{$mDataEndRow}), 2), 0)" : '0' !!}</td>
                @endforeach
                @for ($c = $mQCount; $c < $mCols - 2; $c++)
                    <td style="background-color: #C6E0B4;"></td>
                @endfor
                <td style="background-color: #C6E0B4;">{!! $hasMData
                    ? "=IFERROR(ROUND(AVERAGE({$mTotalColStr}{$startDataRow}:{$mTotalColStr}{$mDataEndRow}), 2), 0)"
                    : '0' !!}</td>
                <td></td>
            @endif
        </tr>


        <tr>
            <td colspan="{{ $totalCols }}"></td>
        </tr>
        <tr>
            <td colspan="{{ $totalCols }}"></td>
        </tr>

        @php
            $currentRow = $startDataRow + $maxDataRows + 9;
        @endphp
    @endfor

    {{-- Evaluation Summary --}}
    @php
        $wStudent = \App\Models\Educational\Evaluation\EvaluationScore::WEIGHT_STUDENT;
        $wManagement = \App\Models\Educational\Evaluation\EvaluationScore::WEIGHT_MANAGEMENT;
        $totalWeight = $wStudent + $wManagement;

        $studentFormula =
            count($studentScoreRanges) > 0
                ? '=IFERROR(ROUND(AVERAGE(' . implode(',', $studentScoreRanges) . '), 2), 0)'
                : '0';

        $managementFormula =
            count($managementScoreRanges) > 0
                ? '=IFERROR(ROUND(AVERAGE(' . implode(',', $managementScoreRanges) . '), 2), 0)'
                : '0';

    @endphp

    <tr>
        <td colspan="{{ $totalCols }}"><strong>សេចក្តីសង្ខេបលទ្ធផល (Evaluation Summary)</strong></td>
    </tr>
    <tr>
        <td colspan="3">សរុបការវាយតម្លៃពីនិស្សិត (Total Student Evaluators)</td>
        <td colspan="2"><strong>{{ $totalStudentEvaluators }}</strong></td>
    </tr>
    <tr>
        <td colspan="3">សរុបការវាយតម្លៃពីថ្នាក់គ្រប់គ្រង (Total Management Evaluators)</td>
        <td colspan="2"><strong>{{ $totalManagementEvaluators }}</strong></td>
    </tr>
    <tr>
        <td colspan="3">មធ្យមភាគនិស្សិត (Student Average) x {{ $wStudent }}</td>
        <td colspan="2"><strong>{!! $studentFormula !!}</strong></td>
    </tr>
    @php $studentAvgRow = $currentRow + 3; @endphp

    <tr>
        <td colspan="3">មធ្យមភាគថ្នាក់ដឹកនាំ (Management Average) x {{ $wManagement }}</td>
        <td colspan="2"><strong>{!! $managementFormula !!}</strong></td>
    </tr>
    @php $managementAvgRow = $currentRow + 4; @endphp

    <tr>
        <td colspan="3"><strong>ពិន្ទុសរុបរួម (Weighted Average)</strong></td>
        <td colspan="2"><strong>{!! "=IFERROR(ROUND(((D{$studentAvgRow} * {$wStudent}) + (D{$managementAvgRow} * {$wManagement})) / {$totalWeight}, 2), 0)" !!}</strong></td>

    </tr>

    <tr>
        <td colspan="3"><strong>កម្រិតវាយតម្លៃ (Grade)</strong></td>
        <td colspan="2"><strong>{{ $data['scoreSummary']['grade']['grade'] ?? 'N/A' }}</strong></td>
    </tr>

</table>
