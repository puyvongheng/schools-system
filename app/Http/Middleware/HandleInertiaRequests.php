<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
class HandleInertiaRequests extends Middleware
{

    protected $rootView = 'app';

    /**
     * កំណត់ Version របស់ Assets ដើម្បីឱ្យ Inertia ឆែកមើលពេលមានការ Update
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * កំណត់ទិន្នន័យដែលត្រូវចែករំលែក (Share) ទៅកាន់ Vue Components ទាំងអស់
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        // ទាញយកព័ត៌មានបន្ថែមរបស់ User (ដូចជា រូបភាព, ឈ្មោះពិត, ស្ថានភាពសិស្ស/គ្រូ)
        if ($user) {
            $user->load('userInformation');
            $user->load(['teacher', 'student']);
        }

        return [
            ...parent::share($request),

            // កំណត់ប្រភេទសាលារៀន (ឧទាហរណ៍៖ K12 ឬ University)
            'school_type' => config('app.school_type', env('APP_SCHOOL_TYPE', 'university')),
            'csrf_token' => csrf_token(),

            // ព័ត៌មានការចូលប្រើប្រាស់ និងសិទ្ធិ (Authentication & Permissions)
            'auth' => [
                'user' => $user ? [
                    'student' => $user->student ? array_merge($user->student->toArray(), [
                        'is_leader' => \App\Models\Educational\Curriculum\CurriculumLeader::where('student_id', $user->student->id)
                            ->where('is_active', true)
                            ->exists()
                    ]) : null,
                    'teacher' => $user->teacher,
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => ($user->userInformation && $user->userInformation->avatar)
                        ? \Illuminate\Support\Facades\Storage::url($user->userInformation->avatar)
                        : null,
                ] : null,
                'permissions' => $user ? $user->getAllPermissions()->pluck('name')->toArray() : [],
                'roles' => $user ? $user->roles->map(fn($role) => [
                    'name' => $role->name,
                    'display_name' => $role->display_name,
                    'color' => $role->color,
                    'icon' => $role->icon
                ])->toArray() : [],
            ],

            // បញ្ជូនសារដំណឹង (Flash Messages) ដូចជា success ឬ error
            'flash' => [
                'success' => session('success'),
                'error' => session('error'),
                'warning' => session('warning'),
                'info' => session('info'),
            ],
        ];
    }
}
