@component('mail::message')
# រៀបចំលីងប្ដូរពាក្យសម្ងាត់សារជាថ្មី

សួស្តី **{{ $name }}**,

យើងបានទទួលសំណើសុំផ្លាស់ប្តូរពាក្យសម្ងាត់សម្រាប់គណនីរបស់អ្នក។ ប្រសិនបើអ្នកចង់បន្ត សូមចុចលើប៊ូតុងខាងក្រោមដើម្បីកំណត់ពាក្យសម្ងាត់ថ្មី៖

@component('mail::button', ['url' => $url, 'color' => 'primary'])
កំណត់ពាក្យសម្ងាត់ថ្មី
@endcomponent

<div style="background: #f8fafc; padding: 20px; border-radius: 8px; border-left: 4px solid #6366f1; margin: 20px 0;">
    <p style="margin: 0; color: #475569; font-size: 14px;">
        <strong>ចំណាំ៖</strong> តំណភ្ជាប់នេះនឹងផុតកំណត់ក្នុងរយៈពេល {{ config('auth.passwords.'.config('auth.defaults.passwords').'.expire') }} នាទី។
    </p>
</div>

ប្រសិនបើអ្នកមិនបានស្នើសុំការផ្លាស់ប្តូរនេះទេ សូមកុំធ្វើអ្វីទាំងអស់។ គណនីរបស់អ្នកនឹងនៅតែមានសុវត្ថិភាព។

សូមអរគុណ,<br>
{{ config('app.name') }}

@slot('subcopy')
ប្រសិនបើអ្នកមានបញ្ហាក្នុងការចុចប៊ូតុង "កំណត់ពាក្យសម្ងាត់ថ្មី" សូមចម្លង និងបិទភ្ជាប់ URL ខាងក្រោមទៅក្នុងកម្មវិធីរុករកបណ្ដាញរបស់អ្នក៖
[{{ $url }}]({{ $url }})
@endslot
@endcomponent
