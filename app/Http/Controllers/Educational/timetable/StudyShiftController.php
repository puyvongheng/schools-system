<?php
namespace App\Http\Controllers\Educational\timetable;
use App\Http\Controllers\Controller;
use App\Models\Educational\Timetable\StudyShift;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StudyShiftController extends Controller
{
    public function index()
    {
        $studyShifts = StudyShift::all();
        return Inertia::render('Educational/timetables/StudyShiftIndex', [
            'studyShifts' => $studyShifts
        ]);
    }

    
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'start_time' => 'nullable',
            'end_time' => 'nullable',
            'is_weekend' => 'boolean'
        ]);

        $shift = StudyShift::create($data);
        return redirect()->back()->with('success', 'Study Shift created successfully.');
    }

    public function show($id)
    {
        return StudyShift::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $shift = StudyShift::findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string',
            'start_time' => 'nullable',
            'end_time' => 'nullable',
            'is_weekend' => 'boolean'
        ]);

        $shift->update($data);
        return redirect()->back()->with('success', 'Study Shift updated successfully.');
    }

    public function destroy($id)
    {
        StudyShift::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Study Shift deleted successfully.');
    }
}
