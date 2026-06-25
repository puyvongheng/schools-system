<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use App\Models\Educational\Student\Student;
use App\Models\User;
use App\Models\UserInformation\UserInformation;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class StudentUserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.students.edit', only: ['createParentUser', 'createStudentUser']),
        ];
    }

    public function createParentUser(Request $request, $user_information_id)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'nullable|min:6',
        ]);

        try {
            DB::beginTransaction();

            // 1. Base record from route
            $inputUserInfo = UserInformation::findOrFail($user_information_id);

            if ($inputUserInfo->user_id) {
                return redirect()->back()->with('error', 'គណនីនេះបានភ្ជាប់រួចហើយ');
            }

            // 2. Find or create user
            $user = User::where('email', $request->email)->first();

            if (! $user) {
                $user = User::create([
                    'name' => $inputUserInfo->full_name ?? 'Parent User',
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                ]);
            }

            // 3. Always reload canonical UserInformation
            $canonicalInfo = $user->userInformation;

            // 4. If no canonical record → attach input
            if (! $canonicalInfo) {
                $inputUserInfo->update([
                    'user_id' => $user->id,
                ]);

                $canonicalInfo = $inputUserInfo;
            }

            // 5. If different record → merge safely
            if ($canonicalInfo->id !== $inputUserInfo->id) {
                $this->mergeParentInformation($inputUserInfo, $canonicalInfo);
            }

            // 6. Ensure role
            if (! $user->hasRole('Parent')) {
                $user->assignRole('Parent');
            }

            DB::commit();

            return redirect()->back()->with(
                'success',
                'បានភ្ជាប់គណនីជោគជ័យ: '.$request->email
            );

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Create Parent User Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    private function mergeParentInformation($oldInfo, $canonicalInfo)
    {
        // Move all child relationships safely
        UserInformation::where('mom_user_information_id', $oldInfo->id)
            ->update(['mom_user_information_id' => $canonicalInfo->id]);

        UserInformation::where('dad_user_information_id', $oldInfo->id)
            ->update(['dad_user_information_id' => $canonicalInfo->id]);

        // Mark instead of delete (safe history tracking)
        $oldInfo->update([
            'merged_to' => $canonicalInfo->id,
        ]);
    }

    public function createStudentUser(Request $request, $user_information_id)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);

        try {
            DB::beginTransaction();
            $userInfo = UserInformation::findOrFail($user_information_id);

            if ($userInfo->user_id) {
                return redirect()->back()->with('error', 'គណនីបានប្រើពីមុនមកហើយ');
            }

            $user = User::where('email', $request->email)->first();

            if ($user) {
                // Verify password
                if (! Hash::check($request->password, $user->password)) {
                    throw ValidationException::withMessages([
                        'email' => 'Email ឬ password មិនត្រឹមត្រូវ',
                    ]);
                }

                // MERGE LOGIC: Link student record to the existing profile if necessary
                $existingInfo = $user->userInformation;
                if ($existingInfo && $existingInfo->id !== $userInfo->id) {
                    Student::where('user_information_id', $userInfo->id)
                        ->update(['user_information_id' => $existingInfo->id]);

                    $userInfo->delete();
                    $userInfo = $existingInfo;
                } else {
                    $userInfo->update(['user_id' => $user->id]);
                }
            } else {
                $user = User::create([
                    'name' => $userInfo->full_name ?? 'Student User',
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                ]);
                $userInfo->update(['user_id' => $user->id]);
            }

            $user->assignRole('Student');

            DB::commit();

            return redirect()->back()->with('success', 'បានភ្ជាប់គណនីសម្រាប់សិស្សជោគជ័យ។ Email: '.$request->email);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Create Student User Error', ['message' => $e->getMessage()]);

            return redirect()->back()->with('error', 'មានបញ្ហាក្នុងការបង្កើតគណនី: '.$e->getMessage());
        }
    }
}
