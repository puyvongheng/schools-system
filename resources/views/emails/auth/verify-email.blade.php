@component('mail::message')
# បញ្ជាក់អាសយដ្ឋានអ៊ីមែលរបស់អ្នក

សួស្តី **{{ $name }}**,

សូមចុចលើប៊ូតុងខាងក្រោមដើម្បីបញ្ជាក់អាសយដ្ឋានអ៊ីមែលរបស់អ្នក និងចាប់ផ្តើមប្រើប្រាស់គណនីរបស់អ្នក៖

@component('mail::button', ['url' => $url, 'color' => 'primary'])
បញ្ជាក់អ៊ីមែលឥឡូវនេះ
@endcomponent

<div style="background: #f8fafc; padding: 20px; border-radius: 8px; border-left: 4px solid #6366f1; margin: 20px 0;">
    <p style="margin: 0; color: #475569; font-size: 14px;">
        ប្រសិនបើអ្នកមិនបានបង្កើតគណនីទេ សូមកុំធ្វើអ្វីទាំងអស់។
    </p>
</div>

សូមអរគុណ,<br>
{{ config('app.name') }}

@slot('subcopy')
ប្រសិនបើអ្នកមានបញ្ហាក្នុងការចុចប៊ូតុង "បញ្ជាក់អ៊ីមែលឥឡូវនេះ" សូមចម្លង និងបិទភ្ជាប់ URL ខាងក្រោមទៅក្នុងកម្មវិធីរុករកបណ្ដាញរបស់អ្នក៖
[{!! $url !!}]({!! $url !!})
@endslot
@endcomponent
