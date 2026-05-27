<?php

namespace App\Http\Controllers\Educational\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Educational\Timetable\TeacherTeachingTime;

use Illuminate\Http\Request;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class TeacherTeachingTimeController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.teachers.view', only: ['index']),
            new Middleware('permission:academic.teachers.edit', only: ['toggle']),
        ];
    }
    /**
     * Get assigned time slot ids for a teacher.
     */
    public function index($teacherId)
    {
        return TeacherTeachingTime::where('teacher_id', $teacherId)
            ->pluck('time_slot_id');
    }

    /**
     * Toggle a teaching time slot on or off.
     */
    public function toggle(Request $request)
    {
        $data = $request->validate([
            'teacher_id'   => 'required|exists:teachers,id',
            'time_slot_id' => 'required|exists:timetables_time_slots,id',
            'checked'      => 'required|boolean',
        ]);

        if ($data['checked']) {
            TeacherTeachingTime::firstOrCreate([
                'teacher_id'   => $data['teacher_id'],
                'time_slot_id' => $data['time_slot_id'],
            ]);
        } else {
            TeacherTeachingTime::where([
                'teacher_id'   => $data['teacher_id'],
                'time_slot_id' => $data['time_slot_id'],
            ])->delete();
        }

        return response()->json(['success' => true]);
    }
}
