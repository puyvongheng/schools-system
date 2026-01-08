<?php

namespace App\Http\Controllers\Educational;

use App\Http\Controllers\Controller;

use App\Models\{User,  UserInformation};
use Illuminate\Http\Request;        
use Illuminate\Validation\Rule;
use App\Models\Educational\{Student, AcademicYear, School, Subject, Teacher};
use Illuminate\Support\Facades\{Auth, DB, Log, Hash};
use Inertia\Inertia;


class TeacherController extends Controller
{

    private function filterTeachers(?int $schoolId, ?string $search)
    {
        return Teacher::with([
            'userInformation.user', // 👈 load role
            // ៤. យកតែ id និង name របស់ Roles
            'userInformation.user.roles' => function ($q) {
                $q->select('roles.id', 'roles.name');
            }
            
            ])
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhereHas('userInformation', function ($q2) use ($search) {
                            $q2->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(10)->through(function ($teacher) {
            // ៤. ឆែកលុប Pivot ចេញពី Roles មុននឹងបោះទៅ Frontend
            if ($teacher->userInformation && $teacher->userInformation->user) {
                $teacher->userInformation->user->roles->each(function ($role) {
                    $role->makeHidden('pivot');
                });
            }
            return $teacher;
        });
    }

    public function index(Request $request) // Inject Request
    {
        $user = Auth::user();
        // ប្រើ ?? ដើម្បីជ្រើសរើសតម្លៃដំបូងដែលមិនមែនជា null
        $schoolId = $user->teacher?->school_id ?? $user->userInformation?->teacher?->school_id;

        // if (!$schoolId) {
        //     return redirect()->back()->with('error', 'Your account is not linked to a school.');
        // }


        $teachers = $this->filterTeachers($schoolId, $request->search);

        $subjects = Subject::bySchool($schoolId)->get(); 

        return Inertia::render('Educational/Teacher/Index', [
            'teachers' => $teachers,
            'allSubjects' => $subjects, // 👈 Pass to Vue

            'filters' => $request->only(['search']), // Pass filters back to Vue
        ]);
    }

    public function apiTeacherSubjects($teacherId)
    {
        $teacher = Teacher::with('subjects')->findOrFail($teacherId);

        // Return all subjects from school + mark assigned ones
        $schoolId = $teacher->school_id;

        $allSubjects = Subject::bySchool($schoolId)->get()->map(function ($subject) use ($teacher) {
            return [
                'id' => $subject->id,
                'name' => $subject->name,
                'code' => $subject->code,
                'assigned' => $teacher->subjects->contains($subject->id), // active/assigned
            ];
        });

        return response()->json([
            'teacher' => [
                'id' => $teacher->id,
                'name' => $teacher->userInformation?->first_name,
                'last_name' => $teacher->userInformation?->last_name,
            ],
            'subjects' => $allSubjects
        ]);
    }



    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        if (!$schoolId) {
            return redirect()->back()->withErrors(['error' => 'Current user is not associated with any school.']);
        }

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'gender' => 'required|in:male,female',
            'dob' => 'nullable|date',
            'phone' => 'nullable|string|max:20',
            'position' => 'required|in:teacher,principal,head_of_department,vice_principal',
            'code' => ['required', 'string', 'max:50', Rule::unique('teachers')->where('school_id', $schoolId)],
            'avatar' => 'nullable|image|max:2048',
        ]);

        try {
            DB::transaction(function () use ($validated, $schoolId) {

                // 1. Prepare Teacher Data
                $teacherData = [
                    'code' => $validated['code'],
                    'position' => $validated['position'],
                    'school_id' => $schoolId,
                ];

                // 2. Prepare User Info Data
                $userInfoData = [
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                    'gender' => $validated['gender'],
                    'dob' => $validated['dob'],
                    'phone' => $validated['phone'] ?? null,
                    // Handle file upload if present
                    'avatar' => request()->file('avatar') ? request()->file('avatar')->store('avatars', 'public') : null,
                ];

                // 3. Create using the Model helper (or manually here)
                Teacher::createWithUserInformation(null, $teacherData, $userInfoData);
            });

            return redirect()->route('teachers.index')
                ->with('success', 'Teacher created successfully.');
        } catch (\Exception $e) {
            \Log::error('Teacher Store Error: ' . $e->getMessage());
            return redirect()->back()->withErrors(['error' => 'Failed to create teacher. Please try again.']);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $teacher = Teacher::with([
            'userInformation',
            'user',
            'subjects',
            'timeSlots',
            'school'
        ])->findOrFail($id);

        return Inertia::render('Educational/Teacher/Show', [
            'teacher' => $teacher
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $teacher = Teacher::findOrFail($id);

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'gender' => 'required|in:male,female',
            'dob' => 'nullable|date',
            'phone' => 'nullable|string|max:20',
            'position' => 'required',
            // Ignore current ID for unique check
            'code' => ['required', Rule::unique('teachers')->ignore($teacher->id)->where('school_id', $teacher->school_id)],
        ]);

        try {
            DB::transaction(function () use ($teacher, $validated) {
                // Update Teacher Table
                $teacher->update([
                    'code' => $validated['code'],
                    'position' => $validated['position']
                ]);
                // Update User Information Table
                $teacher->userInformation()->update([
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                    'gender' => $validated['gender'],
                    'dob' => $validated['dob'],
                    'phone' => $validated['phone'],
                ]);
            });
            return redirect()->back()->with('success', 'Teacher updated successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Update failed.']);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $teacher = Teacher::findOrFail($id);

        try {
            DB::transaction(function () use ($teacher) {
                // Remove User Account if strict dependency exists?
                // Usually we might just detach the user_id, but here we delete info
                if ($teacher->userInformation) {
                    $teacher->userInformation->delete();
                }

                // If a User login exists, do we delete it? 
                // Depends on policy. For now, let's keep the User record but detach or soft delete logic elsewhere.

                $teacher->delete();
            });

            return redirect()->route('teachers.index')->with('success', 'Teacher deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Delete failed.']);
        }
    }

    /**
     * Create a Login User for the Teacher
     */
    public function createUserLogin(Request $request, Teacher $teacher)
    {
        if ($teacher->user_id) {
            return redirect()->back()->withErrors(['error' => 'This teacher already has a login account.']);
        }

        $validated = $request->validate([
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'name' => 'required|string',
            'role_id' => 'required|exists:roles,id', // 🆕 ត្រូវប្រាកដថាមាន role ហ្នឹងមែន
        ]);

        DB::transaction(function () use ($teacher, $validated) {
            // 1. Create User
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);
            

            
            $user->roles()->attach($validated['role_id']);

            // 2. Link User ID to Teacher and UserInfo
            // Note: Update both if your database schema requires it
            $teacher->update(['user_id' => $user->id]);
            if ($teacher->userInformation) {
                $teacher->userInformation->update(['user_id' => $user->id, 'email' => $validated['email']]);
            }


        });

        return redirect()->back()->with('success', 'Login account created successfully!');
    }

    /**
     * Assign Subjects and TimeSlots
     */
    public function assignSchedule(Request $request, $id)
    {
        $teacher = Teacher::findOrFail($id);

        $validated = $request->validate([
            'subject_ids' => 'array',
            'subject_ids.*' => 'exists:subjects,id',
            'time_slot_ids' => 'array',
            'time_slot_ids.*' => 'exists:time_slots,id',
        ]);

        try {
            DB::transaction(function () use ($teacher, $request) {
                $teacher->subjects()->sync($request->input('subject_ids', []));
                $teacher->timeSlots()->sync($request->input('time_slot_ids', []));
            });

            return redirect()->back()->with('success', 'Schedule updated successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Failed to assign schedule.']);
        }
    }




public function assignSubjects(Request $request, $id)
{
    $teacher = Teacher::findOrFail($id);

    $validated = $request->validate([
        'subject_ids' => 'array',
        'subject_ids.*' => 'exists:subjects,id',
    ]);

    try {
        // Sync subjects
        $teacher->subjects()->sync($validated['subject_ids'] ?? []);

        // ✅ Return JSON instead of redirect
        return response()->json([
            'success' => true,
            'message' => 'Subjects assigned successfully',
            'assigned_subject_ids' => $teacher->subjects()->pluck('id'),
        ]);
    } catch (\Exception $e) {
        \Log::error('Assign Subjects Error: '.$e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to assign subjects',
        ], 500);
    }
}

}
