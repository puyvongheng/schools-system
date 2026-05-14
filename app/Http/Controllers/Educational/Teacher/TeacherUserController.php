<?php

namespace App\Http\Controllers\Educational\Teacher;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Educational\Teacher\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class TeacherUserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.teachers.edit', only: ['createUserLogin']),
        ];
    }
    public function createUserLogin(Request $request, Teacher $teacher)
    {
        if ($teacher->user_id) {
            return redirect()->back()->withErrors(['error' => 'This teacher already has a login account.']);
        }

        $validated = $request->validate([
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'name' => 'required|string',
            'role_id' => 'required|exists:roles,id',
        ]);

        DB::transaction(function () use ($teacher, $validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            $user->roles()->attach($validated['role_id']);
            $teacher->update(['user_id' => $user->id]);

            if ($teacher->userInformation) {
                $teacher->userInformation->update([
                    'user_id' => $user->id,
                    'email' => $validated['email'],
                ]);
            }
        });

        return redirect()->back()->with('success', 'Login account created successfully!');
    }
}
