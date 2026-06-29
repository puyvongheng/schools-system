<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    /**
     * បង្ហាញទំព័រស្នើសុំផ្លាស់ប្ដូរពាក្យសម្ងាត់។
     */
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword', [
            'status' => session('status'),
        ]);
    }

    /**
     * ដោះសោ និងផ្ញើតំណភ្ជាប់សម្រាប់ផ្លាស់ប្ដូរពាក្យសម្ងាត់។
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // 1. Validate Email
        $request->validate([
            'email' => 'required|email',
        ], [
            'email.required' => 'សូមបញ្ចូលអ៊ីមែលរបស់អ្នក។',
            'email.email' => 'អ៊ីមែលដែលអ្នកបញ្ចូលមិនត្រឹមត្រូវទេ។',
        ]);

        // 2. Send Reset Link
        $status = Password::sendResetLink($request->only('email'));

        // 3. ✅ SUCCESS: Redirect back with status message (Inertia handles this)
        if ($status == Password::RESET_LINK_SENT) {
            return back()->with('status', 'តំណសម្រាប់ផ្លាស់ប្ដូរពាក្យសម្ងាត់ត្រូវបានផ្ញើទៅអ៊ីមែលរបស់អ្នកហើយ។');
        }

        // 4. ❌ FAILURE: Throw validation error (Inertia puts this in form.errors.email)
        $message = $status === Password::RESET_THROTTLED
            ? 'សូមរង់ចាំមួយរយៈសិន មុនពេលព្យាយាមម្តងទៀត។'
            : 'មិនអាចរកឃើញអ៊ីមែលនេះនៅក្នុងប្រព័ន្ធទេ។ សូមពិនិត្យម្តងទៀត។';

        throw ValidationException::withMessages([
            'email' => [$message],
        ]);
    }
}
