<?php

namespace App\Http\Controllers\Educational;

use App\Models\Educational\Subject;
use App\Http\Controllers\Controller;
use App\Models\Educational\Major;
use App\Models\Educational\Teacher;
use App\Models\Educational\Faculty;
use App\Models\Educational\Department;
use App\Models\Educational\DegreeLevel;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    public function index(Request $request)
    {
        $query = Subject::with(['major.department.faculty', 'teachers.userInformation']);

        if ($request->filled('faculty_id')) {
            $query->whereHas('major.department', function($q) use ($request) {
                $q->where('faculty_id', $request->faculty_id);
            });
        }

        if ($request->filled('department_id')) {
            $query->whereHas('major', function($q) use ($request) {
                $q->where('department_id', $request->department_id);
            });
        }

        if ($request->filled('major_id')) {
            $query->where('major_id', $request->major_id);
        }

        if ($request->filled('degree_level_id')) {
            $query->whereHas('major.majorDegreeLevel', function($q) use ($request) {
                $q->where('degree_level_id', $request->degree_level_id);
            });
        }

        if ($request->filled('teacher_id')) {
            $query->whereHas('teachers', function($q) use ($request) {
                $q->where('teachers.id', $request->teacher_id);
            });
        }

        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['name', 'code', 'created_at'];
            $field = in_array($request->sort_field, $allowedSorts)? $request->sort_field: 'created_at';
            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';
            $query->orderBy($field, $order);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        return Inertia::render('Educational/Subject/Index', [
            'subjects'    => $query->paginate(10)->withQueryString(),
            'majors'      => Major::get(),
            'departments' => Department::get(),
            'faculties'   => Faculty::get(),
            'degreeLevels'=> DegreeLevel::get(),
            'teachers'    => Teacher::with('userInformation')->get(),
            'filters'     => $request->only(['faculty_id', 'department_id', 'major_id', 'degree_level_id', 'teacher_id', 'sort_field', 'sort_order']),
        ]);
    }


    public function assignTeachers(Request $request, Subject $subject)
    {
        $request->validate([
            'teacher_ids' => 'array',
            'teacher_ids.*' => 'exists:teachers,id',
        ]);

        $subject->teachers()->sync($request->teacher_ids);

        return back()->with('success', 'Teachers assigned successfully');
    }




    public function store(Request $request)
    {
        $request->validate([
            'name' => [
                            'required',
                            'string',
                            'max:255',
                            // Unique name within the context of a major (if major_id is provided)
                            Rule::unique('subjects')->where(function ($query) use ($request) {
                                return $query->where('major_id', $request->major_id);
                            })
                        ],


             'code' => [ // Assuming 'code' should be globally unique or unique within major
                'nullable', // Or 'required' if every subject must have a code
                'string',
                'max:50',
                Rule::unique('subjects')->where(function ($query) use ($request) {
                    // Make code unique globally if major_id is null, or unique within major
                    if ($request->major_id) {
                        return $query->where('major_id', $request->major_id);
                    }
                    return $query->whereNotNull('code'); // Check global uniqueness if no major_id
                })
            ],


            'major_id' => 'nullable|exists:majors,id',

            

        ]);
        Subject::create($request->all());
        return back()->with('success', 'Subject created successfully');
    }
    



  public function update(Request $request, Subject $subject)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('subjects')->where(function ($query) use ($request) {
                    return $query->where('major_id', $request->major_id);
                })->ignore($subject->id) // Ignore current subject
            ],
            'code' => [
                'nullable', // Or 'required'
                'string',
                'max:50',
                Rule::unique('subjects')->where(function ($query) use ($request) {
                    if ($request->major_id) {
                        return $query->where('major_id', $request->major_id);
                    }
                    return $query->whereNotNull('code');
                })->ignore($subject->id) // Ignore current subject
            ],
            'major_id' => 'nullable|exists:majors,id',
            'credits'  => 'nullable|integer|min:0|max:10', // Example
            'description' => 'nullable|string', // Example
            // Add other subject-specific fields here
        ]);

        try {
            $subject->update($validated); // Use $validated array
            return back()->with('success', 'Subject updated successfully');
        } catch (\Exception $e) {
            \Log::error("Failed to update subject: " . $e->getMessage(), ['subject_id' => $subject->id, 'request' => $request->all()]);
            return back()->with('error', 'Failed to update subject.');
        }
    }




    public function destroy(Subject $subject)
    {
        $subject->delete();

        return back()->with('success', 'Subject deleted successfully');
    }
}
