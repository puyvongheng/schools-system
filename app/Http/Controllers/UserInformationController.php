<?php

namespace App\Http\Controllers;

use App\Models\UserInformation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserInformationController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name'       => 'required|string|max:100',
            'last_name'        => 'required|string|max:100',
            'latin_first_name' => 'nullable|string|max:100',

            'latin_last_name'  => 'nullable|string|max:100',
            'profession'       => 'nullable|string|max:150',
            'gender'           => 'nullable|in:male,female,other',
            'dob'              => 'nullable|date',
            'phone'            => 'nullable|string|max:20',
            'avatar'           => 'nullable|image|max:2048',
            'cover'            => 'nullable|image|max:4096',
            
        ]);


        $userInfo = UserInformation::createForUser(
            Auth::id(),
            $data
        );


        return response()->json([
            'success' => true,
            'data' => $userInfo,
        ]);
    }


    
    public function show(UserInformation $userInformation)
    {
        return response()->json($userInformation);
    }


    public function update(Request $request, UserInformation $userInformation)
    {
        $data = $request->validate([
            'avatar'           => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'cover'            => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',

            'first_name'       => 'required|string|max:100',
            'last_name'        => 'required|string|max:100',
            'latin_first_name' => 'nullable|string|max:100',
            'latin_last_name'  => 'nullable|string|max:100',

            'profession'       => 'nullable|string|max:150',
            'phone'            => 'nullable|string|max:20',
            'gender'           => 'nullable|in:male,female,other',
            'dob'              => 'nullable|date',
        ]);


        $userInformation->updateForUser($data);

        // ✅ ប្តូរពី return json មកជា redirect វិញ
        return redirect()->back();
    }
}
