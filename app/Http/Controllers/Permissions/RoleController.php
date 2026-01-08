<?php

namespace App\Http\Controllers\Permissions;

use App\Http\Controllers\Controller;


use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Inertia\Inertia;

use Illuminate\Support\Facades\Auth;

use App\Http\Traits\CheckPermission;

class RoleController extends Controller
{

use CheckPermission;
    //permissions*************************************
     public function page_permissions()
    {

    $this->checkPermission(['view_user', 'edit_user', 'delete_user']);
        return Inertia::render('Permissions/permissions');
    }
    
      // API to fetch permissions
    public function permissions()
    {
        return Permission::all();
    }
     // API: create new permission
    public function storePermission(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:permissions,name',
        ]);

        $permission = Permission::create(['name' => $request->name]);

/*
        $permission = Permission::create([
            'name' => $request->name,
            'school_id' => $schoolId, // assign to current school
        ]);*/



        return response()->json([
            'success' => true,
            'permission' => $permission
        ], 201);
    }

/*

    public function storePermission(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'scope' => 'required|in:global,school,shop',
        ]);

        $schoolId = $request->user()->school_id;
        $shopId = $request->user()->shop_id;

        $data = ['name' => $request->name];

        if ($request->scope === 'school') {
            $data['school_id'] = $schoolId;
        } elseif ($request->scope === 'shop') {
            $data['shop_id'] = $shopId;
        }

        $permission = Permission::create($data);

        return response()->json([
            'success' => true,
            'permission' => $permission
        ], 201);
    }
*/


    // In RoleController
    public function updatePermission(Request $request, $id)
{
    $request->validate([
        'name' => 'required|unique:permissions,name,' . $id,
    ]);

    $permission = Permission::findOrFail($id);

      /*  $permission = Permission::where('id', $id)
            ->where('school_id', $schoolId)
            ->firstOrFail();*/

    $permission->name = $request->name;
    $permission->save();

    return response()->json([
        'success' => true,
        'permission' => $permission
    ]);
}

/*
    public function updatePermission(Request $request, $id)
    {
        $user = $request->user();
        $schoolId = $user->school_id;
        $shopId = $user->shop_id;

        $request->validate([
            'name' => 'required',
        ]);

        // Find permission only if it belongs to this user's school/shop or is global
        $permission = Permission::where('id', $id)
            ->where(function ($q) use ($schoolId, $shopId) {
                $q->whereNull('school_id')
                    ->whereNull('shop_id')           // global
                    ->orWhere('school_id', $schoolId) // school
                    ->orWhere('shop_id', $shopId);   // shop
            })
            ->firstOrFail();

        $permission->name = $request->name;
        $permission->save();

        return response()->json([
            'success' => true,
            'permission' => $permission
        ]);
    }*/



//roles*******************************************
      public function page_index()
    {
        // You can optionally pass data here
        return Inertia::render('Permissions/Roles');
    }
    // GET /api/roles
    public function index()
    {
        return Role::with('permissions')->get();
    }

    // POST /api/roles    *********create role nedd name role and lis or array prromistion 
public function store(Request $request)
{
    $request->validate([
        'name' => 'required|unique:roles,name',
        'permissions' => 'array', // optional list of permissions
    ]);

    // Create role
    $role = Role::create(['name' => $request->name]);

    // Assign permissions if provided
    if ($request->permissions) {
        $role->syncPermissions($request->permissions);
    }

    return response()->json([
        'success' => true,
        'role' => $role->load('permissions') // return role with its permissions
    ], 201);
}


// Update role and permissions
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|unique:roles,name,' . $id, // ignore current role
            'permissions' => 'array',
        ]);

        $role = Role::findOrFail($id);
        $role->name = $request->name;
        $role->save();

        // Sync permissions
        $role->syncPermissions($request->permissions ?? []);

        return response()->json([
            'success' => true,
            'role' => $role->load('permissions')
        ]);
    }




/*

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'permissions' => 'array', // optional
            'school_id' => 'nullable|exists:schools,id', // for school-scoped roles
            'shop_id' => 'nullable|exists:shops,id',     // for shop-scoped roles
        ]);

        // Create role with optional school/shop scope
        $role = Role::create([
            'name' => $request->name,
            'guard_name' => 'web',
            'school_id' => $request->school_id,
            'shop_id' => $request->shop_id,
        ]);

        // Assign permissions if provided
        if ($request->permissions) {
            // Only allow permissions that belong to the same school/shop or global
            $permissions = Permission::whereIn('id', $request->permissions)
                ->where(function ($q) use ($request) {
                    $q->whereNull('school_id')
                        ->orWhere('school_id', $request->school_id ?? 0)
                        ->orWhere('shop_id', $request->shop_id ?? 0);
                })
                ->get();

            $role->syncPermissions($permissions);
        }

        return response()->json([
            'success' => true,
            'role' => $role->load('permissions')
        ], 201);
    }



    public function update(Request $request, $id)
{
    $request->validate([
        'name' => 'required|string|unique:roles,name,' . $id,
        'permissions' => 'array',
        'school_id' => 'nullable|exists:schools,id',
        'shop_id' => 'nullable|exists:shops,id',
    ]);

    $role = Role::findOrFail($id);
    $role->name = $request->name;
    $role->school_id = $request->school_id;
    $role->shop_id = $request->shop_id;
    $role->save();

    // Sync permissions
    if ($request->permissions) {
        $permissions = Permission::whereIn('id', $request->permissions)
            ->where(function($q) use ($request) {
                $q->whereNull('school_id')
                  ->orWhere('school_id', $request->school_id ?? 0)
                  ->orWhere('shop_id', $request->shop_id ?? 0);
            })
            ->get();

        $role->syncPermissions($permissions);
    } else {
        $role->syncPermissions([]);
    }

    return response()->json([
        'success' => true,
        'role' => $role->load('permissions')
    ]);
}
*/






    // Delete role
    public function destroy($id)
{
    $role = Role::findOrFail($id);

    // optional: detach permissions before deleting
    $role->syncPermissions([]);  

    $role->delete();

    return response()->json([
        'success' => true,
        'message' => 'Role deleted successfully'
    ]);
}




}
