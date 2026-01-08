<?php

namespace App\Http\Controllers\Permissions;

use App\Http\Controllers\Controller;

use Inertia\Inertia;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Http\Request;



class UserController extends Controller
{
    // List users page
    public function page_index()
    {
        return Inertia::render('Permissions/User_role');
    }

    // Page to edit a user's roles
    public function edit_roles_page($id)
    {
        return Inertia::render('Users/EditRoles', ['user_id' => $id]);
    }

    public function index(Request $request)
    {
        $query = User::select('id', 'name', 'email', 'created_at') // រើសតែ field ចាំបាច់
            ->with(['roles' => function ($q) {
                $q->select('roles.id', 'roles.name'); // យកតែ id, name របស់ Role
            }]);

        // 🔍 មុខងារ Search
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        // ↕️ មុខងារ Sorting
        $sortField = $request->input('sort_field', 'id');
        $sortOrder = $request->input('sort_order', 'desc');
        $query->orderBy($sortField, $sortOrder);

        // 📄 ធ្វើ Pagination
        $users = $query->paginate($request->input('per_page', 10));

        // ✨ លុប Pivot data ចេញឱ្យស្អាត (Clean JSON)
        $users->getCollection()->transform(function ($user) {
            $user->roles->makeHidden('pivot');
            return $user;
        });

        return response()->json($users);
    }

    

    // API: list all roles
    public function roles()
    {
        return Role::all();
    }

    // API: update roles for a user
    public function updateRoles(Request $request, $id)
    {
        $request->validate([
            'roles' => 'array',
        ]);
        $user = User::findOrFail($id);
        $user->syncRoles($request->roles);
        return response()->json([
            'success' => true,
            'user' => $user->load('roles')
        ]);
    }



    // API: create user
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'roles' => 'array',
        ]);
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password, // hashed automatically in User model
        ]);
        // Assign roles if provided
        if (!empty($request->roles)) {
            $user->assignRole($request->roles);
        }
        return response()->json([
            'success' => true,
            'user' => $user->load('roles')
        ], 201);
    }



}
