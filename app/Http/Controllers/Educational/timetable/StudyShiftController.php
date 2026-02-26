<?php


namespace App\Http\Controllers\Educational\timetable;

use App\Http\Controllers\Controller;


use App\Models\Educational\StudyShift;
use Illuminate\Http\Request;


class StudyShiftController extends Controller
{
    public function index()
    {
        return StudyShift::all();
    }

    
    public function store(Request $request)
    {
        $data = $request->validate([
            'name_kh' => 'required|string',
            'name_en' => 'nullable|string',
            'start_time' => 'nullable',
            'end_time' => 'nullable',
            'is_weekend' => 'boolean'
        ]);

        return StudyShift::create($data);
    }

    public function show($id)
    {
        return StudyShift::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $shift = StudyShift::findOrFail($id);
        $shift->update($request->all());
        return $shift;
    }

    public function destroy($id)
    {
        StudyShift::findOrFail($id)->delete();
        return response()->json(['message' => 'deleted']);
    }
}
