<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\VerifyEmailChangeMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class EmailUpdateController extends Controller
{
    /**
     * ជំហានទី ១៖ ទទួលសំណើសុំដូរអ៊ីមែល ឆែក Password រួចផ្ញើលីងសម្ងាត់ទៅអ៊ីមែលចាស់
     */
    public function requestChange(Request $request): RedirectResponse
    {

        // 1. ✅ Validate ពិនិត្យទម្រង់ទិន្នន័យផ្ញើមកពី Vue Form
        $request->validate([
            'password' => ['required'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$request->user()->id],
        ], [
            'password.required' => 'សូមបញ្ចូលពាក្យសម្ងាត់បច្ចុប្បន្នរបស់អ្នកដើម្បីបញ្ជាក់។',
            'email.required' => 'សូមបញ្ចូលអាសយដ្ឋានអ៊ីមែលថ្មី។',
            'email.email' => 'ទម្រង់អាសយដ្ឋានអ៊ីមែលមិនត្រឹមត្រូវទេ។',
            'email.unique' => 'អាសយដ្ឋានអ៊ីមែលនេះមានអ្នកដទៃប្រើប្រាស់រួចរាល់ហើយ។',
        ]);

        // 2. 🔐 ផ្ទៀងផ្ទាត់ថាពាក្យសម្ងាត់ដែលគាត់វាយមក ត្រូវជាមួយ Password ពិតប្រាកដដែរឬទេ
        if (! Hash::check($request->password, $request->user()->password)) {
            throw ValidationException::withMessages([
                'password' => ['ពាក្យសម្ងាត់បច្ចុប្បន្នរបស់អ្នកមិនត្រឹមត្រូវទេ។'],
            ]);
        }

        // 3. ⚠️ ការពារកុំឱ្យគាត់យកអ៊ីមែលបច្ចុប្បន្ន (អ៊ីមែលចាស់) មកវាយបញ្ចូលដដែល
        if (strtolower($request->email) === strtolower($request->user()->email)) {
            throw ValidationException::withMessages([
                'email' => ['សូមបញ្ចូលអាសយដ្ឋានអ៊ីមែលថ្មី (មិនអាចដូចអាសយដ្ឋានអ៊ីមែលបច្ចុប្បន្នទេ)។'],
            ]);
        }

        // 4. 🔗 បង្កើត Temporary Signed URL សម្ងាត់បណ្ដោះអាសន្ន (សុពលភាពត្រឹមតែ ១៥ នាទី)
        // វានឹងបង្កប់ User ID និង New Email ទៅជាមួយលីងនោះតែម្ដង ដោយមិនបាច់បង្កើត Table ថ្មីឡើយ
        $verificationUrl = URL::temporarySignedRoute(
            'profile.email.confirm',
            now()->addMinutes(15),
            [
                'user' => $request->user()->id,
                'new_email' => $request->email,
            ]
        );

        // 5. ✉️ ហៅថ្នាក់ Mail (Mailable) ដើម្បីផ្ញើលីងនេះទៅកាន់ "អាសយដ្ឋានអ៊ីមែលចាស់" របស់គាត់
        Mail::to($request->user()->email)->send(new VerifyEmailChangeMail($verificationUrl, $request->email));

        // ត្រឡប់ទៅទំព័រមុនវិញជាមួយ status ដើម្បីឱ្យ Vue បង្ហាញសារដំណឹង
        return back()->with('status', 'email-change-requested');
    }

    /**
     * ជំហានទី ២៖ វគ្គម្ចាស់ដើមចូលទៅបើក Inbox ក្នុងអ៊ីមែលចាស់ រួចចុចលើលីងមកផ្ទៀងផ្ទាត់
     */
    public function confirmChange(Request $request, $userId, $newEmail)
    {
        // 💡 ចំណាំ៖ ប្រព័ន្ធ Laravel URL Signed Middleware នឹងទប់ស្កាត់ដោយស្វ័យប្រវត្តិ
        // ប្រសិនបើលីងនោះហួស ១៥ នាទី ឬត្រូវបាន Hacker លួចកែប្រែកូដនៅលើ URL (លោត Error 403 ភ្លាម)

        if ($request->user()->id != $userId) {
            return redirect()->route('/')->with('error', 'អ្នកគ្មានសិទ្ធិធ្វើសកម្មភាពនេះទេ!');
        }

        // ទាញយកទិន្នន័យ User មកកែប្រែ
        $user = User::findOrFail($userId);

        // 🔄 ធ្វើបច្ចុប្បន្នភាពចូល Table Users ផ្ទាល់តែម្ដង
        $user->forceFill([
            'email' => $newEmail,
            'email_verified_at' => now(), // ព្រោះគាត់ទើបតែចុចលីងផ្ទៀងផ្ទាត់ពី Mail មិញហ្នឹង រួចរាល់ហើយ
        ])->save();

        // រួចរាល់ហើយ ទាត់គាត់ទៅកាន់ទំព័រ Profile Edit វិញជាមួយសារជោគជ័យ
        return redirect()->route('profile.edit')->with('success', 'អាសយដ្ឋានអ៊ីមែលរបស់អ្នក ត្រូវបានផ្លាស់ប្ដូរ និងផ្ទៀងផ្ទាត់ដោយជោគជ័យ!');
    }
}
