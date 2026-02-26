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
            font-size: 11px;
            color: #000;
            line-height: 1.5;
        }

        .moul { font-family: 'Moul', 'Khmer OS Muol Light', serif; }
        .times { font-family: 'Times New Roman', serif; }

        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .text-blue { color: #000080; } /* Typical formal blue */
        .text-red { color: #cc0000; }

        /* Simple Header */
        .header-table {
            width: 100%;
            border: none;
            margin-bottom: 15px;
        }
        .header-table td { vertical-align: top; }

        .header-left {
            font-size: 12pt;
        }
        
        .header-center {
            text-align: center;
        }

        /* Classic Data Table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        /* Standard black vertical borders, thin red horizontal borders for rows */
        .data-table th, .data-table td {
            border: 1px solid #000;
            padding: 3px 5px;
            vertical-align: middle;
            font-size: 10pt;
        }

    

        .data-table th {
            font-family: 'Moul', serif;
            font-size: 10pt;
            font-weight: normal;
            text-align: center;
            background-color: transparent;
        }

        /* Summary Footer */
        .footer-table {
            width: 100%;
            border: none;
            margin-top: 25px;
            font-size: 11pt;
        }
        .footer-table td {
            vertical-align: top;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <!-- Left Side / School Info matching classic style -->
            <td width="30%" class="header-left text-blue moul">
                @if($typefile === 'pdf')
                <div style="text-align: center; margin-bottom: 5px;">
                    <img src="{{ public_path('img/logo/logo.jpg') }}" style="width: 50px; height: auto;">
                </div>
                @endif
                <div style="text-align: center;">សាកលវិទ្យាល័យជាតិមានជ័យ</div>
            </td>
            
            <!-- Center Side / Kingdom of Cambodia -->
            <td width="40%" class="header-center">
                <div class="moul text-blue" style="font-size: 12pt;">ព្រះរាជាណាចក្រកម្ពុជា</div>
                <div class="moul text-blue" style="font-size: 11pt;">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
                <div style="font-family: 'Tacteng', serif; font-size: 24pt; margin-top: -8px; color:#D4AF37">3</div>
                
                <div class="moul text-blue" style="font-size: 14pt; margin-top: 15px;">បញ្ជីរាយនាមនិស្សិត</div>
            </td>

            <!-- Right Side / Print Info -->
            <td width="30%" class="text-right" style="font-size: 10pt; padding-top: 25px;">
                កាលបរិច្ឆេទ: <span class="times">{{ $date }}</span><br>
                អ្នកបញ្ជូន: <span class="moul">{{ $exportedBy }}</span>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th width="5%">ល.រ</th>
                <th width="12%">អត្តលេខ</th>
                <th width="18%">គោត្តនាម និង នាម</th>
                <th width="18%">ឈ្មោះឡាតាំង</th>
                <th width="8%">ភេទ</th>
                <th width="12%">ថ្ងៃខែឆ្នាំកំណើត</th>
                <th width="15%">លេខទូរស័ព្ទ</th>
                <th width="12%">ផ្សេងៗ</th>
            </tr>
        </thead>
        <tbody>
            @forelse($students as $index => $student)
            <tr>
                <td class="text-center times text-bold">{{ $index + 1 }}</td>
                <td class="text-center times text-bold">{{ $student->code }}</td>
                <td class="text-bold">
                    {{ $student->userInformation->last_name ?? '' }} 
                    {{ $student->userInformation->first_name ?? '' }}
                </td>
                <td class="times" style="text-transform: uppercase;">
                    {{ $student->userInformation->latin_last_name ?? '' }} 
                    {{ $student->userInformation->latin_first_name ?? '' }}
                </td>
                <td class="text-center">
                    @php $g = $student->userInformation->gender ?? null; @endphp
                    @if($g === 'male')
                        ប្រុស
                    @elseif($g === 'female')
                        ស្រី
                    @else
                        -
                    @endif
                </td>
                <td class="text-center times">
                    {{ $student->userInformation->dob ? \Carbon\Carbon::parse($student->userInformation->dob)->format('d/m/Y') : '-' }}
                </td>
                <td class="text-center times">
                    {{ $student->userInformation->phone ?? '-' }}
                </td>
                <td></td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="text-center" style="padding: 15px;">
                    គ្មានទិន្នន័យ
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <table class="footer-table">
        <tr>
            <td width="35%">
                <div>ចំនួនសិស្សសរុប៖ <span class="times text-bold">{{ count($students) }}</span> នាក់</div>
                <div>ស្រី៖ <span class="times text-bold">{{ collect($students)->filter(function($s) { return ($s->userInformation->gender ?? '') === 'female'; })->count() }}</span> នាក់</div>
            </td>
            <td width="30%" class="text-center">
                <div class="moul" style="font-size: 11pt;">បានឃើញ និងឯកភាព</div>
                <div class="moul" style="margin-top: 5px;">នាយក</div>
                <div style="margin-top: 60px;">.............................................</div>
            </td>
            <td width="35%" class="text-center">
                <div class="times">ធ្វើនៅ..............., ថ្ងៃទី....... ខែ....... ឆ្នាំ២០២...</div>
                <div class="moul" style="margin-top: 5px;">អ្នករៀបចំ</div>
                <div style="margin-top: 60px;">.............................................</div>
            </td>
        </tr>
    </table>
</body>
</html>