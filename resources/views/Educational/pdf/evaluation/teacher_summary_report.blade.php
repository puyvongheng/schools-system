<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            margin: 15mm 15mm 18mm 15mm;
        }

        body {
            font-family: 'Khmer OS Battambang', 'battambang', sans-serif;
            font-size: 10pt;
            color: #000;
            line-height: 1.6;
        }

        .moul {
            font-family: 'muol', 'Moul', 'Khmer OS Muol Light', serif;
            font-weight: normal;
        }

        .text-center { text-align: center; }
        .text-right  { text-align: right; }
        .text-left   { text-align: left; }
        .text-bold   { font-weight: bold; }

        /* ─── HEADER ─────────────────────────────────────────────── */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .header-table td { border: none; vertical-align: top; padding: 0; }

        /* ─── TITLE BLOCK ─────────────────────────────────────────── */
        .title-section {
            text-align: center;
            margin: 10px 0 6px;
        }
        .title-section .doc-title {
            font-family: 'muol', 'Moul', serif;
            font-size: 13pt;
            color: #000080;
        }
        .title-section .doc-sub {
            font-size: 10pt;
            margin-top: 2px;
        }

        /* ─── SECTION TITLE ────────────────────────────────────────── */
        .section-title {
            font-weight: bold;
            font-size: 10.5pt;
            border-bottom: 1px solid #000;
            padding: 2px 0;
            margin: 12px 0 5px;
        }

        /* ─── DATA TABLES ──────────────────────────────────────────── */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.data-table th,
        table.data-table td {
            border: 0.5pt solid #666;
            padding: 4px 6px;
        }
        table.data-table thead th {
            background-color: #d9e1f2;
            text-align: center;
            font-weight: bold;
            font-size: 9.5pt;
        }
        table.data-table td.center { text-align: center; }

        /* ─── GROUP SUMMARY TABLE ──────────────────────────────────── */
        table.group-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.group-table th,
        table.group-table td {
            border: 0.5pt solid #888;
            padding: 4px 6px;
            font-size: 10pt;
        }
        table.group-table thead th {
            background-color: #e2f0d9;
            text-align: center;
            font-weight: bold;
        }
        .score-cell { text-align: center; font-weight: bold; }
        .score-a  { color: #2e7d32; }
        .score-b  { color: #1565c0; }
        .score-c  { color: #f57f17; }
        .score-d  { color: #b71c1c; }

        /* ─── COMMENT BLOCKS ───────────────────────────────────────── */
        table.comment-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.comment-table th,
        table.comment-table td {
            border: 0.5pt solid #aaa;
            padding: 5px 8px;
            vertical-align: top;
            font-size: 9.5pt;
        }
        table.comment-table thead th {
            background-color: #fff2cc;
            text-align: center;
            font-weight: bold;
        }
        .comment-good { background-color: #f0fff0; }
        .comment-bad  { background-color: #fff5f5; }

        /* ─── SIGNATURE ────────────────────────────────────────────── */
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 30px;
        }
        .signature-table td {
            border: none;
            text-align: center;
            vertical-align: top;
            padding: 0 10px;
        }
        .sig-label { font-weight: bold; font-size: 10pt; }
        .sig-name  { margin-top: 40px; font-weight: bold; border-top: 1px solid #000; padding-top: 4px; display: inline-block; min-width: 150px; }

        .grade-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 11pt;
        }

        .no-break { page-break-inside: avoid; }

        hr.divider { border: none; border-top: 0.5pt solid #ccc; margin: 8px 0; }
    </style>
</head>
<body>

{{-- ─────────────────────────── HEADER ─────────────────────────── --}}
@include('Educational.pdf.components.header', [
    'title' => 'សង្ខេបការវាយតម្លៃគ្រូបង្រៀន',
    'exportedBy' => $exportedBy ?? 'N/A',
    'date' => $date ?? now()->format('d/m/Y'),
])

@php
    $teacher = $data['teacher'];
    $scoreSummary = $data['scoreSummary'];
    $subjectBreakdown = collect($data['subjectBreakdown']);
    $multiplication = $data['multiplication'];

    function gradeLabel($avg) {
        if ($avg >= 4.5) return ['A', 'score-a'];
        if ($avg >= 4.0) return ['B', 'score-b'];
        if ($avg >= 3.0) return ['C', 'score-c'];
        return ['D', 'score-d'];
    }

    [$grade, $gradeClass] = gradeLabel($scoreSummary['combined_avg']);
@endphp

{{-- ─────────────────────── TEACHER INFO ────────────────────────── --}}
<table class="data-table no-break" style="margin-bottom:12px;">
    <tr>
        <td width="20%" class="text-bold">ឈ្មោះគ្រូ</td>
        <td width="30%">{{ $teacher['name'] }}</td>
        <td width="20%" class="text-bold">លេខកូដ</td>
        <td width="30%">{{ $teacher['code'] }}</td>
    </tr>
    <tr>
        <td class="text-bold">ឆ្នាំសិក្សា</td>
        <td>{{ $academicYear }}</td>
        <td class="text-bold">ឆមាស</td>
        <td>ឆមាសទី {{ $semester }}</td>
    </tr>
    <tr>
        <td class="text-bold">ចំនួនថ្នាក់</td>
        <td>{{ $scoreSummary['total_classes'] }} ថ្នាក់</td>
        <td class="text-bold">ចំនួនមុខវិជ្ជា</td>
        <td>{{ $scoreSummary['total_subjects'] }} មុខ</td>
    </tr>
</table>

{{-- ─────────────────── SUBJECTS TABLE ──────────────────────────── --}}
@if ($subjectBreakdown->count() > 0)
<div class="section-title">ឈ្មោះ / ចំនួន មុខវិជ្ជា</div>
<table class="data-table no-break">
    <thead>
        <tr>
            <th>ល.រ</th>
            <th>ឈ្មោះមុខវិជ្ជា</th>
            <th>លេខកូដ</th>
            <th>ចំនួនចូលរួម</th>
            <th>ពិន្ទុមធ្យម</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($subjectBreakdown as $i => $subj)
        @php [$sg, $sc] = gradeLabel($subj->avg_score); @endphp
        <tr>
            <td class="center">{{ $i + 1 }}</td>
            <td>{{ $subj->subject_name }}</td>
            <td class="center">{{ $subj->subject_code }}</td>
            <td class="center">{{ $subj->response_count }} / {{ $subj->limit ?? '?' }}</td>
            <td class="center {{ $sc }}">{{ number_format($subj->avg_score, 2) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@endif

{{-- ─────────────────── SCORE SUMMARY ────────────────────────────── --}}
<div class="section-title">ពិន្ទុសរុប (Score Summary)</div>
<table class="data-table no-break">
    <thead>
        <tr>
            <th>ប្រភេទ</th>
            <th>ចំនួនចូលរួម / ដែនកំណត់</th>
            <th>ពិន្ទុមធ្យម</th>
            <th>ពិន្ទុគ្រប់ {{ $multiplication['student_multiplication'] ?? 5 }}x</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="text-bold">និស្សិត (Student)</td>
            <td class="center">{{ $scoreSummary['student_response_count'] }} / {{ $scoreSummary['student_limit'] }}</td>
            <td class="center">{{ number_format($scoreSummary['student_avg'], 2) }}</td>
            <td class="center">{{ number_format($scoreSummary['student_avg'] * ($multiplication['student_multiplication'] ?? 5), 2) }}</td>
        </tr>
        <tr>
            <td class="text-bold">ថ្នាក់ដឹកនាំ (Management)</td>
            <td class="center">{{ $scoreSummary['management_response_count'] }} / {{ $scoreSummary['management_limit'] }}</td>
            <td class="center">{{ number_format($scoreSummary['management_avg'], 2) }}</td>
            <td class="center">{{ number_format($scoreSummary['management_avg'] * ($multiplication['management_multiplication'] ?? 3), 2) }}</td>
        </tr>
        <tr style="background-color: #e2f0d9;">
            <td class="text-bold">ពិន្ទុសរុបរួម</td>
            <td class="center">—</td>
            <td class="center text-bold" colspan="2">
                <span class="{{ $gradeClass }}">{{ number_format($scoreSummary['combined_avg'], 2) }} &nbsp; ({{ $grade }})</span>
            </td>
        </tr>
    </tbody>
</table>

{{-- ─────────────── CRITERIA GROUP SUMMARY ───────────────────────── --}}
@if ($groupSummary->count() > 0)
<div class="section-title">ពិន្ទុតាមក្រុម (Performance by Criteria Group)</div>
<table class="group-table no-break">
    <thead>
        <tr>
            <th width="5%">ល.រ</th>
            <th>ឈ្មោះក្រុម</th>
            <th width="18%">ពិន្ទុនិស្សិត</th>
            <th width="18%">ពិន្ទុថ្នាក់ដឹកនាំ</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($groupSummary as $i => $gs)
        @php
            $sa = $gs['student_avg'];
            $ma = $gs['management_avg'];
            [$sg, $sc] = $sa ? gradeLabel($sa) : ['-', ''];
            [$mg, $mc] = $ma ? gradeLabel($ma) : ['-', ''];
        @endphp
        <tr>
            <td class="center">{{ $i + 1 }}</td>
            <td>{{ $gs['group_name'] }}</td>
            <td class="score-cell {{ $sc }}">{{ $sa ? number_format($sa, 2) . ' (' . $sg . ')' : '—' }}</td>
            <td class="score-cell {{ $mc }}">{{ $ma ? number_format($ma, 2) . ' (' . $mg . ')' : '—' }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@endif

{{-- ─────────────── STUDENT COMMENTS ─────────────────────────────── --}}
@if (count($allStudentComments) > 0)
<div class="section-title">មតិយោបល់ / ចំណុចកែលំអ ពីនិស្សិត</div>
<table class="comment-table no-break">
    <thead>
        <tr>
            <th width="50%">ចំណុចល្អ (Good Points)</th>
            <th width="50%">ចំណុចត្រូវកែ (Improvements)</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($allStudentComments as $c)
        @if (!empty($c['good_points']) || !empty($c['improvements']))
        <tr>
            <td class="comment-good">{{ $c['good_points'] ?: '—' }}</td>
            <td class="comment-bad">{{ $c['improvements'] ?: '—' }}</td>
        </tr>
        @endif
        @endforeach
    </tbody>
</table>
@endif

{{-- ─────────────── MANAGEMENT COMMENTS ──────────────────────────── --}}
@if (count($allManagementComments) > 0)
<div class="section-title">មតិយោបល់ / ចំណុចកែលំអ ពីថ្នាក់ដឹកនាំ</div>
<table class="comment-table no-break">
    <thead>
        <tr>
            <th width="50%">ចំណុចល្អ (Good Points)</th>
            <th width="50%">ចំណុចត្រូវកែ (Improvements)</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($allManagementComments as $c)
        @if (!empty($c['good_points']) || !empty($c['improvements']))
        <tr>
            <td class="comment-good">{{ $c['good_points'] ?: '—' }}</td>
            <td class="comment-bad">{{ $c['improvements'] ?: '—' }}</td>
        </tr>
        @endif
        @endforeach
    </tbody>
</table>
@endif

{{-- ─────────────── SIGNATURE ─────────────────────────────────────── --}}
<table class="signature-table" style="margin-top: 25px;">
    <tr>
        <td width="50%">
            <div class="sig-label">ព្រមព្រៀង</div>
            <div style="font-size:9pt; margin-top:4px;">ថ្ងៃទី ......... ខែ ................. ឆ្នាំ ..............</div>
            <div class="sig-name">នាយកដ្ឋានគ្រប់គ្រងធនធានមនុស្ស</div>
        </td>
        <td width="50%">
            <div class="sig-label">ជូនដំណឹង ({{ $date }})</div>
            <div class="sig-name">អនុប្រធានទទួលបន្ទុកការិយាល័យ</div>
        </td>
    </tr>
</table>

</body>
</html>
