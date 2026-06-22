<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        // 1. ទាញយកអ៊ីមែលរបស់ User ដែលកំពុង Login មកដើម្បីយកទៅធៀបការពារកុំឱ្យដូរ Password ដូច Email
        $userEmail = $request->user()->email;

        // 2. ✅ Validate តែម្តងគត់ឱ្យច្បាស់លាស់ និងម៉ត់ចត់
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'confirmed',
                'different:current_password', // 💡 ដំណោះស្រាយ៖ ហាមមិនឱ្យដូចពាក្យសម្ងាត់បច្ចុប្បន្ន (ចាស់)
                "not_in:{$userEmail}", // 💡 ដំណោះស្រាយ៖ ហាមមិនឱ្យដូចអ៊ីមែលរបស់ User ផ្ទាល់ខ្លួន
                Password::min(8)->symbols(),
            ],
        ], [
            'current_password.required' => 'សូមបញ្ចូលពាក្យសម្ងាត់បច្ចុប្បន្ន។',
            'current_password.current_password' => 'ពាក្យសម្ងាត់បច្ចុប្បន្នមិនត្រឹមត្រូវទេ។',
            'password.required' => 'សូមបញ្ចូលពាក្យសម្ងាត់ថ្មី។',
            'password.different' => 'ពាក្យសម្ងាត់ថ្មីមិនអាចដូចគ្នាទៅនឹងពាក្យសម្ងាត់ចាស់បានទេ!',
            'password.confirmed' => 'ពាក្យសម្ងាត់បញ្ជាក់មិនត្រូវគ្នានោះទេ។',
            'password.not_in' => 'ពាក្យសម្ងាត់ថ្មីមិនអាចដូចគ្នាទៅនឹងអ៊ីមែលបានទេ!',
            'password.min' => 'ពាក្យសម្ងាត់ត្រូវតែមានយ៉ាងហោចណាស់ 8 តួអក្សរ។',
            'password.symbols' => 'ពាក្យសម្ងាត់ត្រូវតែមាននិមិត្តសញ្ញាពិសេសយ៉ាងហោចណាស់ 1 តួ (ឧទាហរណ៍៖ @, #, $, %)',
        ]);

        // 3. ✅ Update ចូលទៅក្នុង Database ដោយប្រើ $request->password ផ្ទាល់
        $request->user()->update([
            'password' => Hash::make($request->password),
        ]);

        return back();
    }
}
