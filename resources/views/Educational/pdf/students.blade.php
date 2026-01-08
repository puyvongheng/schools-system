<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>Student Report</title>
    <style>
        /* ១. ការកំណត់ Font */
        @font-face {
            font-family: 'Battambang';
            src: url("{{ public_path('fonts/KhmerOSbattambang.ttf') }}") format("truetype");
        }
        @font-face {
            font-family: 'Moul';
            src: url("{{ public_path('fonts/KHMMOOL.TTF') }}") format("truetype");
        }
        @font-face {
            font-family: 'Tacteng';
            src: url("{{ public_path('fonts/TACTENG.TTF') }}") format("truetype");
        }

        /* ២. Global Styles */
        body {
            font-family: 'Battambang', sans-serif;
            font-size: 10pt;
            color: #333;
            line-height: 1.4;
        }

        /* ៣. Helper Classes */
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .uppercase { text-transform: uppercase; }
        .font-moul { font-family: 'Moul', serif; }
        .font-tacteng { font-family: 'Tacteng', serif; }
        
        .text-primary { color: #0B3D91; } /* ពណ៌ខៀវក្រម៉ៅ */
        .text-muted { color: #666; }

        /* ៤. Header Table (ជំនួស Flexbox) */
        .header-table {
            width: 100%;
            border: none;
            margin-bottom: 20px;
            border-bottom: 2px solid #0B3D91; /* បន្ទាត់ក្រោម Header */
            padding-bottom: 10px;
        }
        .header-table td { vertical-align: middle; }

        /* ៥. Data Table (តារាងទិន្នន័យ) */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .data-table th {
            background-color: #0B3D91; /* ក្បាលតារាងពណ៌ខៀវ */
            color: #ffffff;
            padding: 10px 5px;
            font-family: 'Moul';
            font-size: 9pt;
            border: 1px solid #0B3D91;
            white-space: nowrap;
        }

        .data-table td {
            padding: 8px 5px;
            border: 1px solid #e0e0e0; /* បន្ទាត់តារាងពណ៌ប្រផេះស្រាល */
            vertical-align: middle;
            font-size: 9pt;
        }

        /* ៦. Zebra Striping (ឆូតឆ្លាស់ពណ៌) */
        .data-table tr:nth-child(even) {
            background-color: #f3f6fc; /* ពណ៌ផ្ទៃមេឃស្រាលៗ */
        }
        
        .badge {
            padding: 3px 6px;
            border-radius: 4px;
            font-size: 8pt;
            color: white;
            background-color: #888;
        }
        .badge-male { background-color: #0d6efd; }
        .badge-female { background-color: #d63384; }

    </style>
</head>
<body>
 <table class="header-table">
        <tr>
            

            <td width="25%">
                            @if($typefile === 'pdf')

                <img src="{{ public_path('img/logo/logo.jpg') }}" style="width: 70px; height: auto;">
                @else
                
                @endif

            </td>
            
            <td width="50%" class="text-center">
                <div class="font-moul text-primary" style="font-size: 14pt;">ព្រះរាជាណាចក្រកម្ពុជា</div>
                <div class="font-moul text-primary" style="font-size: 12pt;">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
                <div class="font-tacteng" style="font-size: 30pt; color: #D4AF37; line-height: 0.5;">3</div>
                
                <div class="font-moul" style="font-size: 16pt; margin-top: 15px;">បញ្ជីរាយនាមនិស្សិត</div>
                <div style="font-size: 10pt;" class="text-muted">Student List Report</div>
            </td>

            <td width="25%" class="text-right">
                <div class="font-moul text-primary" style="font-size: 10pt;">សាកលវិទ្យាល័យជាតិមានជ័យ</div>
                <div style="font-size: 9pt; margin-top: 5px;">
                    <span class="text-bold">កាលបរិច្ឆេទ:</span> {{ $date }}<br>
                    <span class="text-bold">អ្នកបញ្ជូន:</span> {{ $exportedBy }}
                </div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
   
            <tr>
                <th width="5%">ល.រ<br><small>No.</small></th>
                <th width="10%">អត្តលេខ<br><small>ID</small></th>
                <th width="20%">ឈ្មោះខ្មែរ<br><small>Khmer Name</small></th>
                <th width="20%">ឈ្មោះឡាតាំង<br><small>Latin Name</small></th>
                <th width="8%">ភេទ<br><small>Sex</small></th>
                <th width="12%">ថ្ងៃកំណើត<br><small>DOB</small></th>
                <th width="15%">លេខទូរស័ព្ទ<br><small>Phone</small></th>
                <th width="10%">ផ្សេងៗ<br><small>Remark</small></th>
            </tr>
        </thead>
        <tbody>
            @forelse($students as $index => $student)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                
                <td class="text-center text-bold">{{ $student->code }}</td>

                <td>
                    {{ $student->userInformation->last_name ?? '' }} 
                    {{ $student->userInformation->first_name ?? '' }}
                </td>

                <td class="uppercase text-bold" style="color: #444;">
                    {{ $student->userInformation->latin_last_name ?? '' }} 
                    {{ $student->userInformation->latin_first_name ?? '' }}
                </td>

                <td class="text-center">
                    @php $g = $student->userInformation->gender ?? null; @endphp
                    @if($g === 'male')
                        <span style="color: #0B3D91;">ប្រុស</span>
                    @elseif($g === 'female')
                        <span style="color: #d63384;">ស្រី</span>
                    @else
                        -
                    @endif
                </td>

                <td class="text-center">
                    {{ $student->userInformation->dob ? \Carbon\Carbon::parse($student->userInformation->dob)->format('d-M-Y') : '-' }}
                </td>

                <td class="text-center">
                    {{ $student->userInformation->phone ?? '-' }}
                </td>

                <td></td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="text-center" style="padding: 20px; color: #777;">
                    មិនមានទិន្នន័យសិស្សទេ
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <table width="100%" style="margin-top: 30px; border: none;">
        <tr>
            <td width="33%"></td>
            <td width="33%"></td>
            <td width="33%" class="text-center font-moul" style="font-size: 10pt;">
                <div>បានឃើញ និងឯកភាព</div>
                <div style="margin-top: 60px;">ហត្ថលេខា</div>
            </td>
        </tr>
    </table>

</body>
</html>