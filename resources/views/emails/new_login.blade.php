<!DOCTYPE html>
<html>
<head>
    <title>New Login Notification</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f7f6; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; padding: 30px; border-radius: 12px; border: 1px solid #e1e4e8; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
        <h2 style="color: #1a1a1a; margin-top: 0;">សួស្តី {{ $details['name'] }}!</h2>
        <p style="font-size: 16px;">យើងបានកត់ត្រាការចូលប្រើប្រាស់គណនីរបស់អ្នកដោយជោគជ័យ។</p>
        
        <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
            <h3 style="margin-top: 0; font-size: 14px; color: #666; text-transform: uppercase;">ព័ត៌មានលម្អិត (Login Details):</h3>
            <table style="width: 100%; font-size: 15px;">
                <tr>
                    <td style="padding: 5px 0; color: #555; width: 120px;"><strong>ឧបករណ៍ (Device):</strong></td>
                    <td style="padding: 5px 0; color: #1a1a1a;">{{ $details['device'] }}</td>
                </tr>
                <tr>
                    <td style="padding: 5px 0; color: #555;"><strong>អាសយដ្ឋាន IP:</strong></td>
                    <td style="padding: 5px 0; color: #1a1a1a;">{{ $details['ip'] }}</td>
                </tr>
                <tr>
                    <td style="padding: 5px 0; color: #555;"><strong>ពេលវេលា (Time):</strong></td>
                    <td style="padding: 5px 0; color: #1a1a1a;">{{ $details['time'] }}</td>
                </tr>
            </table>
        </div>

        <p style="font-size: 14px; color: #666;">ប្រសិនបើនេះជាអ្នក មិនចាំបាច់ធ្វើអ្វីទាំងអស់។</p>
        <p style="font-size: 14px; color: #d93025; font-weight: bold;">ប្រសិនបើអ្នកមិនបានចូលប្រើប្រាស់ទេ សូមប្តូរពាក្យសម្ងាត់របស់អ្នកជាបន្ទាន់ដើម្បីការពារគណនី។</p>
        
        <hr style="border: 0; border-top: 1px solid #eee; margin: 30px 0;">
        <p style="font-size: 12px; color: #999; text-align: center;">រក្សាសិទ្ធិគ្រប់យ៉ាងដោយប្រព័ន្ធសុវត្ថិភាពរបស់អ្នក។</p>
    </div>
</body>
</html>
