<?php

namespace App\Http\Controllers\Permissions;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:system.monitor.view', only: ['index', 'show']),
            new Middleware('permission:system.monitor.edit', only: ['store', 'updateRoles', 'clearLoginHistory', 'destroyActivity', 'destroy']),
        ];
    }

    public function index(Request $request)
    {
        $users = User::with(['roles:id,name,display_name,color', 'userInformation:id,user_id,avatar,first_name,last_name,latin_first_name,latin_last_name,gender', 'faculty:id,name', 'student', 'teacher'])
            ->when($request->search, fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->when($request->role_filter, fn ($q, $r) => $q->whereHas('roles', fn ($q) => $q->whereIn('id', (array) $r)))
            ->orderBy(
                in_array($request->sort_field, ['id', 'name', 'email', 'created_at']) ? $request->sort_field : 'id',
                $request->sort_order === 'asc' ? 'asc' : 'desc'
            )
            ->paginate(10)
            ->through(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->userInformation?->avatar ? asset('storage/'.$user->userInformation->avatar) : null,
                'email_verified_at' => $user->email_verified_at,
                'created_at' => $user->created_at,
                'last_seen_at' => \Illuminate\Support\Facades\Cache::get('user-last-seen-'.$user->id),
                'roles' => $user->roles->map(fn ($r) => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'display_name' => $r->display_name,
                    'color' => $r->color,
                ]),
                'faculty_name' => $user->faculty?->name,
                'faculty_id' => $user->faculty_id,
                'user_information_id' => $user->userInformation?->id,
                'first_name' => $user->userInformation?->first_name,
                'last_name' => $user->userInformation?->last_name,
                'latin_first_name' => $user->userInformation?->latin_first_name,
                'latin_last_name' => $user->userInformation?->latin_last_name,
                'gender' => $user->userInformation?->gender,
                'student_id' => $user->student?->id,
                'teacher_id' => $user->teacher?->id,
            ]);

        $activities = Activity::where('log_name', 'user_management')->with('causer', 'subject')->latest()->take(20)->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'description' => $a->description,
                'event' => $a->event,
               
             'causer_name' => $a->causer?->userInformation?->full_name ?? $a->causer?->name ?? 'System',
            'causer_avatar' => $a->causer?->userInformation?->avatar ?? null,
            'causer_id' => $a->causer_id,


                'subject_id' =>  $a->subject->id ?? null, // Assuming subject is a Teacher and has userInformation

                'subject_avatar' =>  $a->subject?->userInformation?->avatar ?? null,
                    

                'properties' => $a->properties,
                'created_at' => $a->created_at?->format('d/m/Y H:i'),
            ]);

        return inertia('Permissions/User_role', [
            'users' => $users,
            'allRoles' => Role::select('id', 'name', 'display_name', 'color')->get(),
            'faculties' => \App\Models\Educational\Structure\Faculty::select('id', 'name')->get(),
            'activities' => $activities,
            'filters' => $request->only(['search', 'role_filter', 'sort_field', 'sort_order']),
        ]);
    }

    public function show(User $user)
    {
        $user->load(['roles:id,name', 'userInformation.telegramChat', 'student', 'teacher']);

        $mapAct = fn ($a) => [
            'id' => $a->id,
            'description' => $a->description,
            'event' => $a->event,
            'subject_id' => $a->subject_id,
             'subject_avatar' => $a->subject?->userInformation?->avatar ?? null,

            'causer_name' => $a->causer?->userInformation?->full_name ?? $a->causer?->name ?? 'System',
            'causer_avatar' => $a->causer?->userInformation?->avatar ?? null,
            'causer_id' => $a->causer_id,
            
            
            'properties' => $a->properties,
            'created_at' => $a->created_at?->format('d/m/Y H:i'),
        ];

        return inertia('Permissions/User_detail', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
                'created_at' => $user->created_at,
                'roles' => $user->roles,
                'avatar' => $user->userInformation?->avatar ? asset('storage/'.$user->userInformation->avatar) : null,
                'information' => $user->userInformation,
                'telegram' => $user->userInformation?->telegramChat,
                'student' => $user->student,
                'teacher' => $user->teacher,
            ],
            'activity_history' => Inertia::defer(fn () => Activity::where(['subject_type' => User::class, 'subject_id' => $user->id])
                ->where('log_name', '!=', 'user_login')
                ->with('causer', 'subject')
        
                ->latest()->take(50)->get()->map($mapAct)),
            'login_history' => Inertia::defer(fn () => Activity::where(['subject_type' => User::class, 'subject_id' => $user->id, 'log_name' => 'user_login'])
                ->latest()->take(50)->get()->map(fn ($a) => [
                    'id' => $a->id,
                    'event' => $a->event,
                    'ip' => $a->getExtraProperty('ip'),
                    'user_agent' => $a->getExtraProperty('user_agent'),
                    'created_at' => $a->created_at?->format('d/m/Y H:i'),
                ])),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'dob' => 'nullable|date',
            'sex' => 'nullable|string|in:male,female',
            'faculty_id' => 'nullable|exists:faculties,id',
            'roles' => 'array',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'faculty_id' => $data['faculty_id'] ?? null,
        ]);

        // Create User Information
        \App\Models\UserInformation\UserInformation::create([
            'user_id' => $user->id,
            'gender' => $data['sex'] ?? 'male',
            'dob' => $data['dob'] ?? null,
            'first_name' => $data['name'], // Default first name as the whole name for now
        ]);

        if ($request->roles) {
            $user->syncRoles($request->roles);
        }

        return back()->with('success', 'User created successfully.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'password' => 'nullable|string|min:6',
            'faculty_id' => 'nullable|exists:faculties,id',
        ]);

        $oldData = $user->only(['name', 'email', 'faculty_id']);

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->faculty_id = $data['faculty_id'] ?? null;
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        activity('user_management')
            ->performedOn($user)
            ->event('updated')
            ->withProperties(['old' => $oldData, 'attributes' => $user->only(['name', 'email', 'faculty_id'])])
            ->log("user_updated|{\"name\":\"{$user->name}\"}");

        return back()->with('success', 'User updated successfully.');
    }

    public function updateRoles(Request $request, User $user)
    {
        $request->validate(['roles' => 'array']);
        $oldRoles = $user->getRoleNames();
        $user->syncRoles($request->roles);

        activity('user_management')->performedOn($user)->event('updated')->withProperties([
            'attributes' => ['roles' => $user->fresh()->getRoleNames()],
            'old' => ['roles' => $oldRoles],
        ])->log("user_roles_updated|{\"name\":\"{$user->name}\"}");

        return back()->with('success', 'Roles updated successfully.');
    }

    public function clearLoginHistory(User $user)
    {
        Activity::where(['subject_type' => User::class, 'subject_id' => $user->id, 'log_name' => 'user_login'])->delete();

        return back()->with('success', 'Login history cleared successfully.');
    }

    public function destroyActivity(Activity $activity)
    {
        $activity->delete();

        return back()->with('success', 'Activity deleted successfully.');
    }

    public function verifyEmail(User $user)
    {
        $user->forceFill([
            'email_verified_at' => now(),
        ])->save();

        activity('user_management')
            ->performedOn($user)
            ->event('updated')
            ->log("user_email_verified|{\"name\":\"{$user->name}\"}");

        return back()->with('success', 'Email verified successfully.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Cannot delete yourself!');
        }
        $user->delete();

        return back()->with('success', 'User deleted successfully.');
    }
}
