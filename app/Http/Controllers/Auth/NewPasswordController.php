<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth; // ✅ 1. Import Auth


class NewPasswordController extends Controller
{
    /**
     * Display the password reset view.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
        ]);
    }

    /**
     * Handle an incoming new password request.
     */
    public function store(Request $request): RedirectResponse
    {
        // 1. ✅ Validate inputs (Laravel automatically handles errors & redirects back)
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'email.required' => 'សូមបញ្ចូលអ៊ីមែល។',
            'email.email' => 'អ៊ីមែលមិនត្រឹមត្រូវទេ។',
            'password.required' => 'សូមបញ្ចូលពាក្យសម្ងាត់ថ្មី។',
            'password.confirmed' => 'ពាក្យសម្ងាត់មិនត្រូវគ្នា។',
        ]);

        // 2. ✅ Attempt password reset
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));

                // ✅ 2. Auto Login the user immediately
                Auth::login($user);
            }
        );

        // 3. ✅ SUCCESS: Redirect to Login Page
        // Inertia will treat this redirect properly.
        if ($status === Password::PASSWORD_RESET) {
            return redirect('/');

            // return redirect()->route('login')->with('status', 'ពាក្យសម្ងាត់ត្រូវបានផ្លាស់ប្ដូរដោយជោគជ័យ!');
        }

        // 4. ❌ FAILURE: Throw Validation Exception
        // Inertia catches this and puts the error in `form.errors.email`
        throw ValidationException::withMessages([
            'email' => [trans($status)],
        ]);
    }
}
