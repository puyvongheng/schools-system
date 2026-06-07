<?php

namespace App\Http\Controllers\Permissions;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Permission\Role;
use Spatie\Permission\Models\Permission;
use Inertia\Inertia;
use Illuminate\Validation\Rule;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class RoleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:system.monitor.view', only: ['index']),
            new Middleware('permission:system.monitor.edit', only: ['store', 'update', 'destroy']),
        ];
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Role::query()->with('permissions:id,name');

        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }
        $roles = $query->orderBy('id', 'desc')->paginate($request->input('per_page', 15))->withQueryString();

        // Transform the paginated data to match the expected format if necessary
        // In this case, we can use the paginated response directly and transform in Vue or here.
        // Let's keep it simple and use the paginated object.
        $roles->getCollection()->transform(function ($role) {
            return [
                'id' => $role->id,
                'name' => $role->name,
                'display_name' => $role->display_name,
                'color' => $role->color,
                'level' => $role->level,
                'default_route' => $role->default_route,
                'permissions' => $role->permissions->pluck('name'),
                'created_at' => $role->created_at,
            ];
        });

        // Load recent activity logs
        $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'role')
            ->with('causer')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn($a) => [
                'id' => $a->id,
                'description' => $a->description,
                'event' => $a->event,
                
                'causer_id' => $a->causer_id,
                'causer_type' => class_basename($a->causer_type),
                'causer_name' => $a->causer ? ($a->causer->userInformation?->full_name ?? $a->causer->name) : 'System',
                'causer_avatar' => $a->causer?->userInformation?->avatar,

            'subject_id' => $a->subject_id,
            'properties' => $a->properties,
            'created_at' => $a->created_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Permissions/Roles', [
            'roles' => $roles,
            'filters' => $request->only(['search']),
            // Send all permissions for the create/edit modal dropdown
            'allPermissions' => Permission::select('id', 'name', 'display_name', 'module', 'action')->get(),
            'activities' => $activities,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:roles,name|max:255',
            'display_name' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:255',
            'level' => 'nullable|integer',
            'default_route' => 'nullable|string|max:255',
            'permissions' => 'array'
        ]);

        $role = Role::create([
            'name' => $request->name,
            'display_name' => $request->display_name,
            'color' => $request->color,
            'level' => $request->level ?? 0,
            'default_route' => $request->default_route
        ]);

        if (!empty($request->permissions)) {
            $role->syncPermissions($request->permissions);
        }

        return redirect()->back()->with('success', 'Role created successfully.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Role $role)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role->id)],
            'display_name' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:255',
            'level' => 'nullable|integer',
            'default_route' => 'nullable|string|max:255',
            'permissions' => 'array'
        ]);

        $role->update([
            'name' => $request->name,
            'display_name' => $request->display_name,
            'color' => $request->color,
            'level' => $request->level ?? 0,
            'default_route' => $request->default_route
        ]);

        // Sync permissions (if empty array passed, it removes all permissions)
        $role->syncPermissions($request->permissions ?? []);

        return redirect()->back()->with('success', 'Role updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Role $role)
    {
        // Protected roles that cannot be deleted
        $protectedRoles = ['Admin', 'Teacher', 'Student'];

        if (in_array($role->name, $protectedRoles)) {
            return redirect()->back()->with('error', 'This core system role is protected and cannot be deleted.');
        }

        $role->delete();
        return redirect()->back()->with('success', 'Role deleted successfully.');
    }
}
