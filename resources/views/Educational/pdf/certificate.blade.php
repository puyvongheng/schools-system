<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 0; size: A4 landscape; }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'battambang';
            background: #fff;
            width: 297mm;
            height: 210mm;
        }

        /* ── Outer frame ─────────────────────────── */
        .frame-outer {
            position: absolute;
            top: 10mm; bottom: 10mm; left: 10mm; right: 10mm;
            border: 6px solid #1e3a8a;
            border-radius: 4px;
        }
        .frame-inner {
            position: absolute;
            top: 4px; bottom: 4px; left: 4px; right: 4px;
            border: 1.5px solid #93c5fd;
            border-radius: 2px;
        }

        /* ── Corner ornaments ────────────────────── */
        .corner {
            position: absolute;
            width: 20px; height: 20px;
            border-color: #1e3a8a;
            border-style: solid;
        }
        .corner-tl { top: -1px; left: -1px; border-width: 5px 0 0 5px; }
        .corner-tr { top: -1px; right: -1px; border-width: 5px 5px 0 0; }
        .corner-bl { bottom: -1px; left: -1px; border-width: 0 0 5px 5px; }
        .corner-br { bottom: -1px; right: -1px; border-width: 0 5px 5px 0; }

        /* ── Main layout ─────────────────────────── */
        .main {
            position: absolute;
            top: 18px; bottom: 18px; left: 18px; right: 18px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        /* ── Top header ──────────────────────────── */
        .top-header { display: flex; align-items: center; justify-content: center; gap: 10px; margin-top: 8px; }
        .kingdom { font-family: 'muol'; font-size: 14px; color: #1e40af; line-height: 1.5; }
        .motto   { font-family: 'muol'; font-size: 11px; color: #374151; }
        .crown-img { width: 55px; }

        /* ── School ──────────────────────────────── */
        .school { margin-top: 4px; }
        .school-name { font-family: 'muol'; font-size: 14px; color: #1e3a8a; }
        .school-sub  { font-size: 9px; color: #6b7280; letter-spacing: 1.5px; margin-top: 2px; }

        /* ── Divider ─────────────────────────────── */
        .divider {
            width: 70%;
            height: 2px;
            background: linear-gradient(to right, transparent, #1e3a8a, transparent);
            margin: 6px auto;
        }

        /* ── Certificate title ───────────────────── */
        .cert-title {
            font-family: 'muol';
            font-size: 30px;
            color: #1e3a8a;
            letter-spacing: 4px;
            margin-top: 4px;
            text-shadow: 1px 1px 0 rgba(30,58,138,0.15);
        }

        /* ── Presented to ────────────────────────── */
        .presented-to { font-size: 12px; color: #6b7280; margin-top: 6px; }
        .student-name {
            font-family: 'muol';
            font-size: 24px;
            color: #111827;
            margin-top: 4px;
            padding: 3px 40px;
            border-bottom: 1.5px solid #d1d5db;
            display: inline-block;
        }
        .student-gender { font-size: 10px; color: #9ca3af; margin-top: 2px; }

        /* ── Reason block ────────────────────────── */
        .reason {
            font-size: 11px;
            color: #374151;
            line-height: 1.9;
            margin-top: 6px;
            width: 80%;
        }

        /* ── Stats row ───────────────────────────── */
        .stats-row {
            display: flex;
            gap: 6px;
            justify-content: center;
            margin-top: 8px;
            flex-wrap: wrap;
        }
        .stat-box {
            border: 1px solid #dbeafe;
            border-radius: 6px;
            padding: 4px 10px;
            background: #eff6ff;
            min-width: 70px;
        }
        .stat-box__label { font-size: 8px; color: #6b7280; margin-bottom: 1px; }
        .stat-box__value { font-family: 'muol'; font-size: 14px; color: #1e3a8a; }

        /* Grade badge */
        .grade-badge {
            display: inline-block;
            border-radius: 50%;
            width: 44px; height: 44px;
            line-height: 44px;
            font-family: 'muol';
            font-size: 18px;
            color: #fff;
        }

        /* Pass/Fail pill */
        .status-pill {
            display: inline-block;
            border-radius: 20px;
            padding: 2px 12px;
            font-family: 'muol';
            font-size: 11px;
            color: #fff;
            margin-top: 6px;
        }
        .status-pass { background: #16a34a; }
        .status-fail { background: #dc2626; }

        /* ── Rank box ────────────────────────────── */
        .rank-box {
            margin-top: 6px;
            font-family: 'muol';
            font-size: 16px;
            color: #d97706;
        }

        /* ── Footer ──────────────────────────────── */
        .footer {
            position: absolute;
            bottom: 20px;
            width: 100%;
            padding: 0 40px;
        }
        .footer-inner {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        .footer-left { text-align: left; font-size: 10px; color: #6b7280; line-height: 1.6; }
        .footer-right { text-align: center; }
        .sig-title { font-family: 'muol'; font-size: 10px; color: #1e3a8a; }
        .sig-line  { margin-top: 40px; font-size: 11px; color: #374151; }
        .date-text { font-size: 10px; color: #6b7280; margin-bottom: 4px; }

        /* ── Watermark ───────────────────────────── */
        .watermark {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-family: 'muol';
            font-size: 80px;
            color: rgba(30, 58, 138, 0.04);
            white-space: nowrap;
            pointer-events: none;
        }

        @php
            $rankLabel = match((int)$rank) {
                1 => 'ចំណាត់ថ្នាក់លេខ ១',
                2 => 'ចំណាត់ថ្នាក់លេខ ២',
                3 => 'ចំណាត់ថ្នាក់លេខ ៣',
                default => "ចំណាត់ថ្នាក់លេខ {$rank}",
            };
            $honorLabel = match((int)$rank) {
                1 => '🏆 និទ្ទេសល្អប្រសើរ',
                2 => '🥈 និទ្ទេសល្អណាស់',
                3 => '🥉 និទ្ទេសល្អ',
                default => "👏 ចំណាត់ថ្នាក់ {$rank}",
            };
            $gradeColors = [
                'A'  => '#16a34a',
                'B+' => '#0891b2',
                'B'  => '#2563eb',
                'C+' => '#7c3aed',
                'C'  => '#9333ea',
                'D'  => '#ea580c',
                'E'  => '#dc2626',
                'F'  => '#991b1b',
            ];
            $badgeBg = $gradeColors[$grade] ?? '#6b7280';
        @endphp
    </style>
</head>
<body>

<div class="frame-outer">
    <div class="frame-inner">
        <div class="corner corner-tl"></div>
        <div class="corner corner-tr"></div>
        <div class="corner corner-bl"></div>
        <div class="corner corner-br"></div>

        <div class="watermark">ប័ណ្ណសរសើរ</div>

        <div class="main">

            <!-- Top header -->
            <div class="top-header">
                <div>
                    <div class="kingdom">ព្រះរាជាណាចក្រកម្ពុជា</div>
                    <div class="motto">ជាតិ &nbsp; សាសនា &nbsp; ព្រះមហាក្សត្រ</div>
                </div>
                <img class="crown-img"
                     src="https://upload.wikimedia.org/wikipedia/commons/4/4e/Symbol_of_the_Kingdom_of_Cambodia.svg"
                     alt="seal">
                <div>
                    <div class="school-name">សាកលវិទ្យាល័យជាតិមានជ័យ</div>
                    <div class="school-sub">MEANCHEY NATIONAL UNIVERSITY</div>
                </div>
            </div>

            <div class="divider"></div>

            <!-- Title -->
            <div class="cert-title">ប័ណ្ណសរសើរ</div>

            <!-- Recipient -->
            <div class="presented-to">ជូនចំពោះសិស្ស</div>
            <div class="student-name">{{ $student->latin_last_name }} {{ $student->latin_first_name }}</div>
            <div class="student-gender">{{ $student->gender === 'M' ? 'ភេទប្រុស' : 'ភេទស្រី' }}</div>

            <!-- Reason -->
            <div class="reason">
                ដែលមានស្នាដៃល្អប្រសើរក្នុងការសិក្សា
                សម្រេចបាន<strong>{{ $rankLabel }}</strong>
                ក្នុង{{ $semester?->name ?? '' }}
                ជំនាញ: <strong>{{ $student->major }}</strong>
                ឆ្នាំទី {{ $student->year_level }}
                &nbsp;|&nbsp; ឆ្នាំសិក្សា: {{ $student->academic_year }}
            </div>

            <!-- Stats row -->
            <div class="stats-row">
                <div class="stat-box">
                    <div class="stat-box__label">ពិន្ទុមធ្យម</div>
                    <div class="stat-box__value">{{ $avgScore }}</div>
                </div>
                <div class="stat-box">
                    <div class="stat-box__label">ពិន្ទុសរុប</div>
                    <div class="stat-box__value">{{ $totalScore }}</div>
                </div>
                <div class="stat-box">
                    <div class="stat-box__label">GPA</div>
                    <div class="stat-box__value">{{ number_format($gpa, 2) }}</div>
                </div>
                <div class="stat-box" style="border-color: {{ $badgeBg }}; background: {{ $badgeBg }}18;">
                    <div class="stat-box__label" style="color: {{ $badgeBg }};">ថ្នាក់</div>
                    <div class="stat-box__value" style="color: {{ $badgeBg }};">{{ $grade }}</div>
                </div>
                <div class="stat-box">
                    <div class="stat-box__label">ការពិពណ៌នា</div>
                    <div class="stat-box__value" style="font-size: 11px; color: {{ $badgeBg }};">{{ $description }}</div>
                </div>
            </div>

            <!-- Pass / Fail pill -->
            <div class="status-pill {{ $isPassing ? 'status-pass' : 'status-fail' }}">
                {{ $isPassing ? '✓ ជាប់' : '✗ ធ្លាក់' }}
            </div>

            <!-- Honor label -->
            <div class="rank-box">{{ $honorLabel }}</div>

        </div><!-- /.main -->

        <!-- Footer -->
        <div class="footer">
            <div class="footer-inner">
                <div class="footer-left">
                    <div>ឯកសារលេខ: CERT-{{ str_pad($student->id ?? 0, 5, '0', STR_PAD_LEFT) }}</div>
                    <div>ថ្ងៃចេញ: {{ $date }}</div>
                </div>
                <div class="footer-right">
                    <div class="date-text">
                        ធ្វើនៅបន្ទាយមានជ័យ, ថ្ងៃទី {{ explode('/', $date)[0] }}
                        ខែ {{ explode('/', $date)[1] }}
                        ឆ្នាំ {{ explode('/', $date)[2] }}
                    </div>
                    <div class="sig-title">សាកលវិទ្យាធិការ</div>
                    <div class="sig-line">............................................</div>
                </div>
            </div>
        </div>

    </div><!-- /.frame-inner -->
</div><!-- /.frame-outer -->

</body>
</html>
