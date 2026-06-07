<style>
    .header-table {
        width: 100%;
        border: none;
        border-collapse: collapse;
        margin-bottom: 25px;
    }

    .header-table td {
        vertical-align: top;
        border: none;
        padding: 0;
    }

    .moul {
        font-family: 'muol', 'Moul', serif;
        font-weight: normal;
    }

    .battambang {
        font-family: 'battambang', 'Khmer OS Battambang', sans-serif;
    }

    .text-center {
        text-align: center;
    }

    .text-right {
        text-align: right;
    }

    .text-blue {
        color: #000080;
    }

    body {
        font-family: 'battambang', sans-serif;
        font-size: 11px;
        line-height: 1.6;
        color: #000;
    }
</style>

<table class="header-table">
    <tr>
        <td width="35%" style="vertical-align: top;">
            <table style="width: 100%; border: none; border-collapse: collapse;">
                @if (($typefile ?? 'pdf') === 'pdf')
                    <tr>
                        <td align="center" style="text-align: center; padding-bottom: 6px; border: none;">
                            <img src="{{ public_path('img/logo/logo.png') }}"
                                style="width: 55px; height: 55px; display: block; margin: 0 auto;">
                        </td>
                    </tr>
                @endif
                <tr>
                    <td align="center" class="moul"
                        style="text-align: center; padding-top: 8px; font-size: 10.5pt; border: none; line-height: 1.5;">
                        {{ $schoolName ?? 'សាកលវិទ្យាល័យជាតិមានជ័យ' }}
                    </td>
                </tr>
            </table>
        </td>

        <td width="35%" class="text-center" style="vertical-align: top;">
            <table style="width: 100%; margin: 0 auto; text-align: center; border: none; border-collapse: collapse;">
                <tr>
                    <td class="moul" style="font-size: 12pt; border: none; letter-spacing: 0.5px;">
                        ព្រះរាជាណាចក្រកម្ពុជា
                    </td>
                </tr>
                <tr>
                    <td class="moul" style="font-size: 11pt; padding-top: 5px; border: none;">
                        ជាតិ សាសនា ព្រះមហាក្សត្រ
                    </td>
                </tr>
                <tr>
                    <td class="text-center" style="border: none; padding-top: 2px;">
                        <div style="font-family: 'Tacteng', serif; font-size: 22pt; color: #D4AF37; line-height: 1;">3
                        </div>
                    </td>
                </tr>
            </table>
        </td>

        <td width="30%" class="text-right battambang"
            style="font-size: 10pt; padding-top: 5px; vertical-align: top;">
        </td>
    </tr>
</table>

@if (isset($title) && $title)
    <div class="moul text-center text-blue"
        style="font-size: 14pt; margin-top: 10px; margin-bottom: 20px; width: 100%;">
        {{ $title }}
    </div>
@endif
