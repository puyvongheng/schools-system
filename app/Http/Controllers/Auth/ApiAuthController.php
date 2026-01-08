<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class ApiAuthController extends Controller
{
    // 🟢 Register
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $token = $user->createToken('api_token')->plainTextToken;

        return response()->json(['user' => $user, 'token' => $token], 201);
    }

    // 🟢 Login
    public function login(Request $request)
    {
        // 🔹 Validate login data
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        // 🔹 Attempt authentication
        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'message' => 'Invalid credentials. Please check your email or password.'
            ], 401);
        }

        // 🔹 Get logged-in user
        $user = Auth::user();

        // 🔹 Create Sanctum token
        $token = $user->createToken('api_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'user' => $user,
            'token' => $token
        ]);
    }

    // 🟢 Get User Info
    public function me(Request $request)
    {

        $user = $request->user();
        $user->load([
            'userInformation', 
            'roles',         
            'permissions'
        ]);

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar' =>  url('storage/' . $user->userInformation->avatar)  ,
            'avatar1' =>   $user->userInformation->avatar,

            'phone' => $user->userInformation->phone ?? null,
            'address' => $user->userInformation->address ?? null,
            'role' => $user->roles->pluck('name')->first() ?? 'User',
            'permissions' => $user->permissions->pluck('name'),
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ]);

    }

    // 🟢 Logout
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out']);
    }
}
