<!DOCTYPE html>
<html>
<head>
    <title>2FA Verification Code</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; padding: 20px;">
    <div style="max-width: 500px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 12px; border: 1px solid #eee; text-align: center;">
        <h2 style="color: #4f46e5;">សួស្តី {{ $userName }}!</h2>
        <p>ខាងក្រោមនេះគឺជាលេខកូដបញ្ជាក់សុវត្ថិភាពសម្រាប់ការចូលប្រើប្រាស់គណនីរបស់អ្នក៖</p>
        
        <div style="margin: 30px 0; padding: 15px; background: #f8f9fa; border-radius: 8px; border: 2px dashed #4f46e5; display: inline-block; min-width: 200px;">
            <span style="font-size: 32px; font-weight: bold; color: #4f46e5; letter-spacing: 5px;">{{ $code }}</span>
        </div>

        <p style="font-size: 14px; color: #777;">លេខកូដនេះនឹងផុតកំណត់ក្នុងរយៈពេល ១០ នាទី។</p>
        <p style="font-size: 14px; color: #777;">ប្រសិនបើអ្នកមិនបានព្យាយាមចូលប្រើប្រាស់ទេ សូមព្រងើយកន្តើយនឹងសារនេះ។</p>
        
        <hr style="border: 0; border-top: 1px solid #eee; margin: 30px 0;">
        <p style="font-size: 11px; color: #999;">Security Notification - Protected by 2FA System</p>
    </div>
</body>
</html>
