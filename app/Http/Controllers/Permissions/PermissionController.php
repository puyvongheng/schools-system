<?php

namespace App\Http\Controllers\Permissions;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Inertia\Inertia;
use Illuminate\Validation\Rule;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class PermissionController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:system.permissions.view', only: ['index']),
            new Middleware('permission:system.permissions.edit', only: ['store', 'update', 'destroy']),
        ];
    }
    /**
     * Display a listing of permissions.
     */
    public function index(Request $request)
    {
        $query = Permission::query()->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        return Inertia::render('Permissions/permissions', [
            'permissions' => $query->paginate(30), 
            'filters' => $request->only(['search'])
        ]);
    }

    /**
     * Store a newly created permission.
     */
    public function store(Request $request)
    {
        if ($request->has('is_multi') && $request->is_multi) {
            $request->validate([
                'names' => 'required|array|min:1',
                'names.*' => 'string|max:255',
            ]);

            foreach ($request->names as $name) {
                $name = trim($name);
                if (!empty($name) && !Permission::where('name', $name)->exists()) {
                    $parts = explode('.', $name);
                    $action = count($parts) > 1 ? array_pop($parts) : null;
                    $module = count($parts) > 0 ? implode('.', $parts) : null;

                    Permission::create([
                        'name' => $name,
                        'module' => $module,
                        'action' => $action,
                        'display_name' => $action . ' ' . $module,
                    ]);
                }
            }
            return redirect()->back()->with('success', 'Permissions created successfully.');
        }

        $request->validate([
            'name' => 'required|string|unique:permissions,name|max:255',
            'module' => 'nullable|string|max:255',
            'action' => 'nullable|string|max:255',
            'display_name' => 'nullable|string|max:255',
        ]);

        Permission::create([
            'name' => $request->name,
            'module' => $request->module,
            'action' => $request->action,
            'display_name' => $request->display_name ?? ($request->action . ' ' . $request->module),
        ]);

        return redirect()->back()->with('success', 'Permission created successfully.');
    }

    /**
     * Update the specified permission.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('permissions', 'name')->ignore($id)],
            'module' => 'nullable|string|max:255',
            'action' => 'nullable|string|max:255',
            'display_name' => 'nullable|string|max:255',
        ]);

        $permission = Permission::findOrFail($id);
        $permission->update([
            'name' => $request->name,
            'module' => $request->module,
            'action' => $request->action,
            'display_name' => $request->display_name ?? ($request->action . ' ' . $request->module),
        ]);

        return redirect()->back()->with('success', 'Permission updated successfully.');
    }

    public function destroy($id)
    {
        $permission = Permission::findOrFail($id);
        $permission->delete();
        return redirect()->back()->with('success', 'Permission deleted successfully.');
    }
}
