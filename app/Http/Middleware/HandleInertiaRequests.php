<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
class HandleInertiaRequests extends Middleware
{

    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
         return parent::version($request);

 

    }

    public function share(Request $request): array
    {
        $user = $request->user();

        if ($user) {
            $user->load('userInformation', 'shop',);
            $user->load([ 'teacher', 'student' ]); }


        return [
            ...parent::share($request),
            'csrf_token' => csrf_token(),
            'auth' => [

            
                'user' => $user ? [
                    'student'    => $user->student,
                    'teacher'    => $user->teacher,

                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                    'avatar' => ($user->userInformation && $user->userInformation->avatar)
                        ? \Illuminate\Support\Facades\Storage::url($user->userInformation->avatar)
                        : null,
                ] : null,


                'permissions' => $user ? $user->getAllPermissions()->pluck('name')->toArray() : [],
                'roles' => $user ? $user->roles()->pluck('name')->toArray() : [],
                
            ],
            'flash' => [
                'success' => session('success'),
                'error' => session('error'),
                'warning' => session('warning'),
                'info' => session('info'),
            ],
        ];
    }
}
