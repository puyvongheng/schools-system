<?php

namespace App\Http\Controllers\Educational;

use App\Models\Educational\Subject;
use App\Http\Controllers\Controller;
use App\Models\Educational\Major;
use Illuminate\Http\Request;
use Inertia\Inertia;


class SubjectController extends Controller
{

    public function index(Request $request)
    {
        $query = Subject::with('major');

        // 🔍 Filter by major
        if ($request->filled('major_id')) {
            $query->where('major_id', $request->major_id);
        }

        // 🔃 Sorting
        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['name', 'code', 'created_at'];

            $field = in_array($request->sort_field, $allowedSorts)
                ? $request->sort_field
                : 'created_at';

            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';

            $query->orderBy($field, $order);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        // 📄 Pagination
        $subjects = $query
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Educational/Subject/Index', [
            'subjects' => $subjects,
            'majors'   => Major::select('id', 'name')->get(),
            'filters'  => $request->only([
                'major_id',
                'sort_field',
                'sort_order',
            ]),
        ]);
    }



    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'major_id' => 'nullable|exists:majors,id',
        ]);
        Subject::create($request->all());
        return back()->with('success', 'Subject created successfully');
    }

    public function update(Request $request, Subject $subject)
    {
        $subject->update($request->all());
        return back()->with('success', 'Subject updated successfully');
    }

    public function destroy(Subject $subject)
    {
        $subject->delete();

        return back()->with('success', 'Subject deleted successfully');
    }
}
