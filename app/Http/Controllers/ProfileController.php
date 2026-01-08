<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\UserInformation;
use Illuminate\Support\Facades\Validator;

// for runder and sned data to indeex page profiel 
class ProfileController extends Controller
{


    public function Profile(Request $request): Response
    {
        return Inertia::render('Profile/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
        ]);
    }


    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        // Validate  user
        $userValidator = Validator::make($request->all(), [
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:6',
        ]);
        // if user lgoin 
        if ($userValidator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $userValidator->errors()], 422);
        }


        // Validator user_info
        $infoValidator = Validator::make($request->all(), [
            'first_name' => 'nullable|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'latin_first_name' => 'nullable|string|max:255',
            'latin_last_name' => 'nullable|string|max:255',
            'gender' => 'nullable|in:male,female,other',
            'dob' => 'nullable|date',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'birth_address' => 'nullable|string|max:255',
            'current_address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
        ]);
        //if not valid
        if ($infoValidator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $infoValidator->errors()], 422);
        }



        // ✅ Update user main info
        $user->fill($request->only(['name', 'email']));
        if ($request->filled('password')) {
            $user->password = bcrypt($request->password);
        }
        $user->save();


        //check if user not info create info ahve id    = user id
        $profile = $user->userInformation ?? UserInformation::createForUser($user->id, []);

        // Update user
        $profile->updateForUser($request->only([
            'first_name',
            'last_name',
            'latin_first_name',
            'latin_last_name',
            'gender',
            'dob',
            'avatar',


            'birth_address',
            'current_address',
            'phone',
        ]));




        return response()->json([
            'status' => 'success',
            //'data' => $user->load('userInformation', 'roles', 'student', 'teacher')
        ]);
    }

    // ✅ New: Show profile data (API-style)
    public function show(Request $request)
    {


        return response()->json([
            'success' => true,
            'data' => $request->user()->load([
                'userInformation.birthAddress',
                'userInformation.currentAddress'
            ])

        ]);
    }

    public function showById($id)
    {
        $profile = \App\Models\UserInformation::with([
            'user',
            'birthAddress',
            'currentAddress',
            'student',
            'teacher'
        ])
            ->where('user_id', $id)
            // ->orWhere('id', $id)
            ->first();

        if (!$profile) {
            return response()->json([
                'success' => false,
                'message' => 'User information not found.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [

                'id' => $profile->id,
                'user_id' => $profile->user_id,
                'name' => $profile->user?->name,
                'email' => optional($profile->user)->email,
                'full_name' => trim("{$profile->first_name} {$profile->last_name}"),

                'first_name' => $profile->first_name,
                'last_name' => $profile->last_name,
                'latin_first_name' => $profile->latin_first_name,
                'latin_last_name' => $profile->latin_last_name,
                'gender' => $profile->gender,
                'dob' => $profile->dob,


                'birth_address' => $profile->birthAddress?->only(['id', 'address_line1']),
                'current_address' => $profile->currentAddress?->only(['id', 'address_line1']),
                'avatar' => $profile->avatar ? asset('storage/' . $profile->avatar) : null,


                'student' => $profile->student ? [
                    'id' => $profile->student->id,
                    'school' => $profile->student->school?->name,




                ] : null,


                'teacher' => $profile->teacher ? [
                    'id' => $profile->teacher->id,
                    'school' => $profile->teacher->school?->name,

                ] : null
            ]
        ]);
    }



    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit');
    }

    public function destroy(Request $request): RedirectResponse
    {

        $request->validate([
            'password' => ['required', 'current_password'],
        ]);
        $user = $request->user();
        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return Redirect::to('/');
    }
}
