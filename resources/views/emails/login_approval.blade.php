<!DOCTYPE html>
<html>
<head>
    <title>Login Approval</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px;">
        <h2 style="color: #4f46e5;">សួស្តី {{ $userName }}!</h2>
        <p>យើងបានទទួលការស្នើសុំចូលប្រើប្រាស់គណនីរបស់អ្នកពីឧបករណ៍ថ្មី។</p>
        <p><strong>តើពិតជាអ្នកមែនទេ?</strong></p>
        <div style="margin: 30px 0;">
            <a href="{{ $approvalUrl }}" style="background-color: #4f46e5; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold;">
                បាទ/ចាស ពិតជាខ្ញុំមែន (Yes, it's me)
            </a>
        </div>
        <p>ប្រសិនបើមិនមែនជាអ្នកទេ សូមកុំចុចលើតំណភ្ជាប់នេះ ហើយយើងណែនាំឱ្យអ្នកប្តូរពាក្យសម្ងាត់ជាបន្ទាន់។</p>
        <hr style="border: 0; border-top: 1px solid #eee;">
        <p style="font-size: 12px; color: #777;">នេះជាសារស្វ័យប្រវត្តិពីប្រព័ន្ធសុវត្ថិភាព។</p>
    </div>
</body>
</html>
