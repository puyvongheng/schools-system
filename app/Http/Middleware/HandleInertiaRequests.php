<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Illuminate\Support\Facades\Auth;
use App\Models\SystemSetting;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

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
            $user->load([
                'teacher',
                'student'
            ]);
        }



        return [
            ...parent::share($request),
            'csrf_token' => csrf_token(),
            'auth' => [
                'user' => $request->user(),


                'information' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => $user->userInformation && $user->userInformation->avatar ? \Illuminate\Support\Facades\Storage::url($user->userInformation->avatar) : null,
                ] : null,


                'permissions' => $request->user() ? $request->user()->getAllPermissions()->pluck('name')->toArray() : [],
                'role' => $request->user() ? $request->user()->getRoleNames()->toArray() : [],



            ],

        ];
    }
}
