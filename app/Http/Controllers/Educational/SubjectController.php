<?php

namespace App\Http\Controllers\Educational;

use App\Models\Educational\Subject;
use App\Http\Controllers\Controller;
use App\Models\Educational\Major;
use Illuminate\Http\Request;
use Inertia\Inertia;


class SubjectController extends Controller
{

    public function index()
    {
        return Inertia::render('Educational/Subject/Index', [
            'subjects' => Subject::with('major')->get(),
            'majors'   => Major::all(),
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
