<style>
    .header-table {
        width: 100%;
        border: none;
        margin-bottom: 20px;
    }

    .header-table td {
        vertical-align: top;
        border: none;
    }

    .header-left {
        text-align: left;
    }

    .header-center {
        text-align: center;
    }

    .text-blue {
        /* color: #003a8c; */
    }

    .moul {
        font-family: 'muol', 'Moul', serif;
    }

    .times {
        font-family: 'Times New Roman', serif;
    }

    .text-right {
        text-align: right;
    }

    body {
        font-family: 'battambang', sans-serif;
        font-size: 11px;
        line-height: 1.7;

    }
</style>

<table class="header-table">
    <tr>
        <!-- Left Side / School Info matching classic style -->
        <td width="30%" class="header-left  moul">
            @if(($typefile ?? 'pdf') === 'pdf')
                <div style="text-align: center; margin-bottom: 5px;">
                    <img src="{{ public_path('img/logo/logo.png') }}" style="width: 50px; height: auto;">
                </div>
            @endif
            <div style="text-align: center;">{{ $schoolName ?? 'សាកលវិទ្យាល័យជាតិមានជ័យ' }}</div>
        </td>

        <!-- Center Side / Kingdom of Cambodia -->
        <td width="40%" class="header-center">



            <table style="margin: 0 auto; text-align: center;">
                <tr>
                    <td class="moul" style="font-size: 12pt;">
                        ព្រះរាជាណាចក្រកម្ពុជា
                    </td>
                </tr>
                <tr>
                    <td class="moul" style="font-size: 11pt; padding-top: 3px;">
                        ជាតិ សាសនា ព្រះមហាក្សត្រ
                    </td>
                </tr>
            </table>


            <div style="font-family: 'Tacteng', serif; font-size: 24pt; margin-top: -8px; color:#D4AF37">3</div>

            @if(isset($title) && $title)
                <div class="moul text-blue" style="font-size: 14pt; margin-top: 15px;">{{ $title }}</div>
            @endif
        </td>

        <!-- Right Side / Print Info -->
        <td width="30%" class="text-right" style="font-size: 10pt; padding-top: 25px;">
            <!-- កាលបរិច្ឆេទ: <span class="times">{{ $date ?? now()->format('d/m/Y') }}</span><br>
            អ្នកបញ្ជូន: <span class="moul">{{ $exportedBy ?? 'N/A' }}</span> -->
        </td>
    </tr>
</table>
