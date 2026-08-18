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
            new Middleware('permission:system.users.view', only: ['index', 'show']),
            new Middleware('permission:system.users.edit', only: ['store', 'updateRoles', 'clearLoginHistory', 'destroyActivity', 'destroy']),
        ];
    }

    public function index(Request $request)
    {
        $perPage = (int) $request->input('per_page', 10);
        $users = User::with(['roles:id,name,display_name,color,level', 'userInformation:id,user_id,avatar,first_name,last_name,latin_first_name,latin_last_name,gender', 'faculty:id,name', 'student', 'teacher'])
            ->when($request->search, fn($q, $s) => $q->where(fn($q) => $q->orWhere('email', 'like', "%$s%")))
            ->when($request->role_filter, fn($q, $r) => $q->whereHas('roles', fn($q) => $q->whereIn('id', (array) $r)))
            ->orderBy(
                in_array($request->sort_field, ['id', 'name', 'email', 'created_at']) ? $request->sort_field : 'id',
                $request->sort_order === 'asc' ? 'asc' : 'desc'
            )
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn($user) => [
                'id' => $user->id,
                'name' => $user->userInformation?->first_name
                    ? trim($user->userInformation->first_name . ' ' . ($user->userInformation->last_name ?? ''))
                    : ($user->name ?? 'User'),
                'email' => $user->email,
                'avatar' => $user->userInformation?->avatar ? asset('storage/' . $user->userInformation->avatar) : null,
                'email_verified_at' => $user->email_verified_at,
                'created_at' => $user->created_at,
                'last_seen_at' => \Illuminate\Support\Facades\Cache::get('user-last-seen-' . $user->id),
                'roles' => $user->roles->map(fn($r) => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'display_name' => $r->display_name,
                    'color' => $r->color,
                    'level' => $r->level,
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

        $activities = Activity::where('log_name', 'user_management')->latest()->take(20)->get()
            ->map(function ($a) {
                $causer = null;
                try {
                    $causer = $a->causer;
                } catch (\Throwable $e) {
                }

                $subject = null;
                try {
                    $subject = $a->subject;
                } catch (\Throwable $e) {
                }

                return [
                    'id' => $a->id,
                    'description' => $a->description,
                    'event' => $a->event,

                    'causer_name' => $causer?->userInformation?->full_name ?? $causer?->name ?? 'System',
                    'causer_avatar' => $causer?->userInformation?->avatar ?? null,
                    'causer_id' => $a->causer_id,

                    'subject_id' => $subject->id ?? null,

                    'subject_avatar' => $subject?->userInformation?->avatar ?? null,

                    'properties' => $a->properties,
                    'created_at' => $a->created_at?->format('d/m/Y H:i'),
                ];
            });

        return inertia('Permissions/User_role', [
            'users' => $users,
            'allRoles' => Role::select('id', 'name', 'display_name', 'color', 'level')->orderBy('level', 'desc')->get(),
            'faculties' => \App\Models\Educational\Structure\Faculty::select('id', 'name')->get(),
            'activities' => $activities,
            'filters' => $request->only(['search', 'role_filter', 'sort_field', 'sort_order', 'per_page']),
        ]);
    }

    public function show(User $user)
    {
        $user->load(['roles:id,name', 'userInformation', 'student', 'teacher']);

        $mapAct = function ($a) {
            $causer = null;
            try {
                $causer = $a->causer;
            } catch (\Throwable $e) {
            }

            $subject = null;
            try {
                $subject = $a->subject;
            } catch (\Throwable $e) {
            }

            return [
                'id' => $a->id,
                'description' => $a->description,
                'event' => $a->event,
                'subject_id' => $a->subject_id,
                'subject_avatar' => $subject?->userInformation?->avatar ?? null,

                'causer_name' => $causer?->userInformation?->full_name ?? $causer?->name ?? 'System',
                'causer_avatar' => $causer?->userInformation?->avatar ?? null,
                'causer_id' => $a->causer_id,

                'properties' => $a->properties,
                'created_at' => $a->created_at?->format('d/m/Y H:i'),
            ];
        };

        return inertia('Permissions/User_detail', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
                'created_at' => $user->created_at,
                'roles' => $user->roles,
                'avatar' => $user->userInformation?->avatar ? asset('storage/' . $user->userInformation->avatar) : null,
                'information' => $user->userInformation,
                'telegram' => null,
                'student' => $user->student,
                'teacher' => $user->teacher,
            ],
            'activity_history' => Inertia::defer(fn() => Activity::where(['subject_type' => User::class, 'subject_id' => $user->id])
                ->where('log_name', '!=', 'user_login')
                ->latest()->take(50)->get()->map($mapAct)),
            'user_activity_log' => Inertia::defer(fn() => Activity::where(['causer_type' => User::class, 'causer_id' => $user->id])
                ->where('log_name', '!=', 'user_login')
                ->latest()->take(50)->get()->map($mapAct)),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'dob' => 'nullable|date',
            'sex' => 'nullable|string|in:male,female',
            'faculty_id' => 'nullable|exists:faculties,id',
            'roles' => 'array',
        ]);

        $name = !empty($data['name']) ? $data['name'] : explode('@', $data['email'])[0];

        $user = User::create([
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'faculty_id' => $data['faculty_id'] ?? null,
        ]);

        // Create User Information
        \App\Models\UserInformation\UserInformation::create([
            'user_id' => $user->id,
            'gender' => $data['sex'] ?? 'male',
            'dob' => $data['dob'] ?? null,
            'first_name' => $name,
        ]);

        if ($request->roles) {
            $rolesToSync = $request->roles;

            // 🔒 PRIVILEGE ESCALATION GUARD: Cannot assign roles with level > own max level
            $myMaxLevel = auth()->user()->roles->max('level') ?? 0;
            $rolesToSync = array_values(array_filter($rolesToSync, function ($roleId) use ($myMaxLevel) {
                $role = \Spatie\Permission\Models\Role::find($roleId);

                return $role && $role->level <= $myMaxLevel;
            }));

            $user->syncRoles($rolesToSync);
        }

        return back()->with('success', 'User created successfully.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'email' => 'required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:6',
            'faculty_id' => 'nullable|exists:faculties,id',
        ]);
        $oldData = $user->only(['email', 'faculty_id']);
        $user->email = $data['email'];
        $user->faculty_id = $data['faculty_id'] ?? null;
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        activity('user_management')
            ->performedOn($user)
            ->event('updated')
            ->withProperties(['old' => $oldData, 'attributes' => $user->only(['email', 'faculty_id'])])
            ->log("user_updated|{\"name\":\"{$user->name}\"}");

        return back()->with('success', 'User updated successfully.');
    }

    public function updateRoles(Request $request, User $user)
    {
        $request->validate(['roles' => 'array']);

        $newRoles = $request->roles ?? [];

        // 🔒 PRIVILEGE ESCALATION GUARD: Cannot assign roles with level > own max level
        $myMaxLevel = auth()->user()->roles->max('level') ?? 0;

        $targetUserExistingRoles = $user->roles;
        $unmanageableRoles = $targetUserExistingRoles->filter(fn($r) => $r->level > $myMaxLevel)->pluck('id')->toArray();

        $requestedManageableRoles = array_values(array_filter($newRoles, function ($roleId) use ($myMaxLevel) {
            $role = \Spatie\Permission\Models\Role::find($roleId);

            return $role && $role->level <= $myMaxLevel;
        }));

        $finalRoles = array_merge($unmanageableRoles, $requestedManageableRoles);

        $oldRoles = $user->getRoleNames();
        $user->syncRoles($finalRoles);

        activity('user_management')->performedOn($user)->event('updated')->withProperties([
            'attributes' => ['roles' => $user->fresh()->getRoleNames()],
            'old' => ['roles' => $oldRoles],
        ])->log("user_roles_updated|{\"name\":\"{$user->name}\"}");

        return back()->with('success', 'Roles updated successfully.');
    }

    public function assignProfile(Request $request, User $user)
    {
        $request->validate([
            'type' => 'required|in:teacher,student',
        ]);

        $type = $request->type;
        $userInfo = $user->userInformation;

        if (!$userInfo) {
            $userInfo = \App\Models\UserInformation\UserInformation::create([
                'user_id' => $user->id,
                'first_name' => $user->name,
                'last_name' => '',
                'gender' => 'male',
            ]);
        }

        if ($type === 'teacher') {
            if ($user->teacher) {
                return back()->with('error', 'User is already a teacher');
            }
            \App\Models\Educational\Teacher\Teacher::create([
                'code' => 'TCH-' . strtoupper(substr(uniqid(), -6)),
                'user_information_id' => $userInfo->id,
                'position' => 'teacher',
                'departments_id' => null,
            ]);
        } else {
            if ($user->student) {
                return back()->with('error', 'User is already a student');
            }
            $latestAcademicYear = \App\Models\Educational\Calendar\AcademicYear::latest('id')->first();
            \App\Models\Educational\Student\Student::create([
                'code' => 'STU-' . strtoupper(substr(uniqid(), -6)),
                'user_information_id' => $userInfo->id,
                'academic_year_id' => $latestAcademicYear ? $latestAcademicYear->id : null,
                'verification_status' => 'pending',
                'status' => 'active',
            ]);
        }

        return back()->with('success', 'Profile assigned successfully.');
    }

    public function destroyActivity(Activity $activity)
    {
        $activity->delete();

        return back()->with('success', 'Activity deleted successfully.');
    }

    public function verifyEmail(User $user)
    {
        if ($user->email_verified_at) {
            $user->forceFill([
                'email_verified_at' => null,
            ])->save();

            activity('user_management')
                ->performedOn($user)
                ->event('updated')
                ->log("user_email_unverified|{\"name\":\"{$user->name}\"}");

            return back()->with('success', 'Email unverified successfully.');
        }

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
