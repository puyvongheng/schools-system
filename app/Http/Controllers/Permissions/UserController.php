<?php

namespace App\Http\Controllers\Permissions;

use App\Http\Controllers\Controller;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = User::with('roles:id,name');

        // 1. 🔍 Search Logic (រក្សាទុកដដែល)
        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            });
        }

        // 2. 🛡️ Filter by Role (បន្ថែមថ្មី)
        if ($request->filled('role_filter')) {
            $roleIds = $request->role_filter; // ឥឡូវវាជា Array [1, 2]

            // ប្រើ whereIn ដើម្បីឆែកមើលថា User មាន Role ណាមួយក្នុងចំណោម Role ដែលបានរើស
            $query->whereHas('roles', function ($q) use ($roleIds) {
                // ប្រាកដថា $roleIds ជា array (ដើម្បីសុវត្ថិភាព)
                $ids = is_array($roleIds) ? $roleIds : [$roleIds];
                $q->whereIn('id', $ids);
            });
        }

        // 3. ↕️ Sorting Logic (បន្ថែមថ្មី)
        $sortField = $request->input('sort_field', 'id'); // Default sort by ID
        $sortOrder = $request->input('sort_order'); // យកតម្លៃពី Request សិន

        $sortOrder = in_array($sortOrder, ['asc', 'desc']) ? $sortOrder : 'desc';
        // ការពារកុំឱ្យ sort field ខុសពី column ដែលមាន
        $allowedSorts = ['id', 'name', 'email', 'created_at'];
        if (in_array($sortField, $allowedSorts)) {
            $query->orderBy($sortField, $sortOrder);
        } else {
            $query->orderBy('id', 'desc');
        }

        // 4. Pagination
        $users = $query->paginate(10)->through(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at,
                'roles' => $user->roles->map(fn($r) => ['id' => $r->id, 'name' => $r->name]),
            ];
        });

        return Inertia::render('Permissions/User_role', [
            'users' => $users,
            'allRoles' => Role::select('id', 'name')->get(),
            // Load recent activity logs
            'activities' => \Spatie\Activitylog\Models\Activity::where('log_name', 'user_management')
                ->with('causer')
                ->latest()
                ->take(20)
                ->get()
                ->map(fn($a) => [
                    'id'          => $a->id,
                    'description' => $a->description,
                    'event'       => $a->event,
                    'causer_name' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                    'subject_id'  => $a->subject_id,
                    'properties'  => $a->properties,
                    'created_at'  => $a->created_at?->format('d/m/Y H:i'),
                ]),
            // បញ្ជូន State ត្រឡប់ទៅ Vue វិញ ដើម្បីកុំឱ្យបាត់ពេល Refresh
            'filters' => $request->only(['search', 'role_filter', 'sort_field', 'sort_order']),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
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
            'password' => Hash::make($request->password),
        ]);

        if (!empty($request->roles)) {
            $user->syncRoles($request->roles);
        }

        // Redirect back with Success Message
        return redirect()->back()->with('success', 'User created successfully.');
    }

    /**
     * Update roles specifically.
     */
    public function updateRoles(Request $request, User $user)
    {
        $request->validate([
            'roles' => 'array'
        ]);

        $oldRoles = $user->getRoleNames();
        $user->syncRoles($request->roles);
        $newRoles = $user->fresh()->getRoleNames();

        // Manually log role changes since syncRoles doesn't trigger model events
        activity('user_management')
            ->performedOn($user)
            ->event('updated')
            ->withProperties([
                'attributes' => ['roles' => $newRoles],
                'old'        => ['roles' => $oldRoles],
            ])
            ->log("Roles for user \"{$user->name}\" were updated.");

        return redirect()->back()->with('success', 'Roles updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'Cannot delete yourself!');
        }

        $user->delete();

        return redirect()->back()->with('success', 'User deleted successfully.');
    }
}
