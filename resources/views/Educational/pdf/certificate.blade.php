<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            margin: 0;
        }
        body {
            font-family: 'battambang';
            margin: 0;
            padding: 0;
            background-color: #fff;
        }
        .container {
            width: 100%;
            height: 100%;
            padding: 50px;
            box-sizing: border-box;
            position: relative;
            text-align: center;
        }
        /* Border Logic */
        .border {
            position: absolute;
            top: 20px;
            bottom: 20px;
            left: 20px;
            right: 20px;
            border: 5px solid #1e3a8a;
            padding: 2px;
        }
        .border-inner {
            border: 2px solid #3b82f6;
            height: 100%;
            width: 100%;
            box-sizing: border-box;
            position: relative;
        }

        /* Content */
        .header {
            margin-top: 40px;
        }
        .kingdom {
            font-family: 'muol';
            font-size: 22px;
            color: #1e40af;
        }
        .motto {
            font-family: 'muol';
            font-size: 16px;
            margin-top: 5px;
        }
        .school-info {
            margin-top: 30px;
        }
        .school-name {
            font-family: 'muol';
            font-size: 20px;
            color: #1e3a8a;
        }

        .cert-title {
            margin-top: 50px;
            font-family: 'muol';
            font-size: 40px;
            color: #1e3a8a;
            letter-spacing: 2px;
        }
        .presented-to {
            margin-top: 20px;
            font-size: 18px;
            color: #4b5563;
        }
        .name {
            margin-top: 15px;
            font-family: 'muol';
            font-size: 32px;
            color: #111827;
            border-bottom: 2px solid #e5e7eb;
            display: inline-block;
            padding: 0 50px;
        }
        .reason {
            margin-top: 25px;
            font-size: 18px;
            width: 80%;
            margin-left: 10px;
            line-height: 1.8;
            margin: 25px auto 0 auto;
        }
        .rank-box {
            margin-top: 30px;
            font-family: 'muol';
            font-size: 24px;
            color: #d97706; /* Goldish */
        }

        .footer {
            position: absolute;
            bottom: 80px;
            width: 100%;
            left: 0;
            padding: 0 100px;
            box-sizing: border-box;
        }
        .signature-section {
            width: 40%;
            float: right;
            text-align: center;
        }
        .date {
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .medal {
            position: absolute;
            top: 50px;
            right: 80px;
            width: 120px;
            opacity: 0.1;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="border">
            <div class="border-inner">
                
                <div class="header">
                    <div class="kingdom">ព្រះរាជាណាចក្រកម្ពុជា</div>
                    <div class="motto">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
                    <div style="margin-top: 10px;">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/4/4e/Symbol_of_the_Kingdom_of_Cambodia.svg" style="width: 80px;">
                    </div>
                </div>

                <div class="school-info">
                    <div class="school-name">សាកលវិទ្យាល័យជាតិមានជ័យ</div>
                    <div style="font-size: 14px; margin-top: 5px;">MEANCHEY NATIONAL UNIVERSITY</div>
                </div>

                <div class="cert-title">ប័ណ្ណសរសើរ</div>
                
                <div class="presented-to">ជូនចំពោះសិស្សឈ្មោះ</div>
                <div class="name">{{ $student->latin_last_name }} {{ $student->latin_first_name }}</div>

                <div class="reason">
                    ដែលមានស្នាដៃល្អប្រសើរក្នុងការសិក្សា សម្រេចបានលទ្ធផល <br>
                    <strong>{{ $rank == 1 ? 'ចំណាត់ថ្នាក់លេខ ១' : ($rank == 2 ? 'ចំណាត់ថ្នាក់លេខ ២' : 'ចំណាត់ថ្នាក់លេខ ៣') }}</strong> <br>
                    <span style="font-size: 16px;">មធ្យមភាគពិន្ទុ៖ <strong>{{ $avgScore }}</strong> &nbsp; | &nbsp; មធ្យមភាគនិទ្ទេស (GPA)៖ <strong>{{ $gpa }}</strong></span> <br>
                    ជំនាញ៖ {{ $student->major }} ឆ្នាំទី៖ {{ $student->year_level }} {{ $semester->name ?? '' }} <br>
                    ក្នុងឆ្នាំសិក្សា៖ {{ $student->academic_year }}
                </div>

                <div class="rank-box">
                    🏆 {{ $rank == 1 ? 'និទ្ទេសល្អប្រសើរ' : ($rank == 2 ? 'និទ្ទេសល្អណាស់' : 'និទ្ទេសល្អ') }} 🏆
                </div>

                <div class="footer">
                    <div class="signature-section">
                        <div class="date">ធ្វើនៅបន្ទាយមានជ័យ, ថ្ងៃទី {{ explode('/', $date)[0] }} ខែ {{ explode('/', $date)[1] }} ឆ្នាំ {{ explode('/', $date)[2] }}</div>
                        <div style="font-family: 'muol';">សាកលវិទ្យាធិការ</div>
                        <div style="margin-top: 80px;">.........................................</div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</body>
</html>
