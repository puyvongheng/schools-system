<?php

namespace App\Http\Controllers\Educational\RoomManagement;

use App\Http\Controllers\Controller;
use App\Models\Educational\RoomManagement\StudentDesk;
use Illuminate\Http\Request;

class StudentDeskController extends Controller
{
    public function index()
    {
        return StudentDesk::with(['student.userInformation', 'roomItem.room'])->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|exists:students,id',
            'room_item_id' => 'required|exists:room_items,id',
        ]);

        return StudentDesk::create($data);
    }

    public function show($id)
    {
        return StudentDesk::with(['student', 'roomItem'])->findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $desk = StudentDesk::findOrFail($id);
        $desk->update($request->all());
        return $desk;
    }

    public function destroy($id)
    {
        StudentDesk::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
