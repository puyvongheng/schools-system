<?php

namespace App\Http\Controllers\Educational\timetable;

use App\Http\Controllers\Controller;
use App\Models\Educational\TimeSlot;
use App\Models\Educational\StudyShift;
use App\Models\Educational\School;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;

class TimeSlotController extends Controller
{
    // =============== INDEX (For Vue Inertia) ===============
    public function index()
    {
        $timeSlots = TimeSlot::with([
            'shift:id,name_kh',
            'school:id,name'
        ])->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'label' => trim($item->label),
                    'session_day' => trim($item->session_day),
                    'session_time_start' => substr($item->session_time_start, 0, 5),
                    'session_time_end' => substr($item->session_time_end, 0, 5),
                    'is_active' => $item->is_active,
                    'shift' => $item->shift,
                    'school' => $item->school,
                ];
            });

        return Inertia::render('Educational/timetables/TimeSlotIndex', [
            'timeSlots' => $timeSlots,
            'shifts' => StudyShift::select('id', 'name_kh')->get(),
            'schools' => School::select('id', 'name')->get(),
            'days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        ]);
    }


    private function formatTime($value)
    {
        if (!$value) return null;

        // If already in HH:MM format
        if (preg_match('/^\d{2}:\d{2}$/', $value)) {
            return $value;
        }

        // If value is array from dayjs object
        if (is_array($value) && isset($value['$d'])) {
            return date('H:i', strtotime($value['$d']));
        }

        // If ISO 8601 string from dayjs
        if (strtotime($value)) {
            return date('H:i', strtotime($value));
        }

        return null;
    }


    public function store(Request $request)
    {
        try {

            // Convert Dayjs objects / timestamps / ISO strings to HH:MM
            $request->merge([
                'session_time_start' => $this->formatTime($request->session_time_start),
                'session_time_end' => $this->formatTime($request->session_time_end),
            ]);

            $data = $request->validate([
                'shift_id' => 'required|exists:study_shifts,id',
                'school_id' => 'required|exists:schools,id',
                'slot_type' => 'nullable|string|max:50',
                'label' => 'nullable|string|max:100',
                'session_day' => 'required|string',
                'session_time_start' => 'required|date_format:H:i',
                'session_time_end' => 'required|date_format:H:i',
                'is_active' => 'boolean'
            ]);

            $slot = TimeSlot::create($data);

         

            return response()->json([
                'message' => 'Time slot created successfully',
                'data' => $slot
            ], 201);
        } catch (\Exception $e) {

            Log::error('TimeSlot Store Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return response()->json([
                'message' => 'Failed to create time slot',
                'error' => $e->getMessage()
            ], 500);
        }
    }



    public function update(Request $request, $id)
    {
        try {
            $slot = TimeSlot::findOrFail($id);

            // Convert Dayjs objects to HH:mm (IMPORTANT!)
            $request->merge([
                'session_time_start' => $this->formatTime($request->session_time_start),
                'session_time_end' => $this->formatTime($request->session_time_end),
            ]);

            $data = $request->validate([
                'shift_id' => 'required|exists:study_shifts,id',
                'school_id' => 'required|exists:schools,id',
                'slot_type' => 'nullable|string|max:50',
                'label' => 'nullable|string|max:100',
                'session_day' => 'required|string',
                'session_time_start' => 'required|date_format:H:i',
                'session_time_end' => 'required|date_format:H:i',
                'is_active' => 'boolean'
            ]);

            $slot->update($data);

            return response()->json([
                'message' => 'Time slot updated successfully',
                'data' => $slot
            ]);
        } catch (\Exception $e) {

            Log::error('TimeSlot Update Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'id' => $id,
                'request' => $request->all()
            ]);

            return response()->json([
                'message' => 'Failed to update time slot',
                'error' => $e->getMessage()
            ], 500);
        }
    }



    public function destroy($id)
    {
        try {
            $slot = TimeSlot::findOrFail($id);
            $slot->delete();

            return response()->json([
                'message' => 'Time slot deleted successfully'
            ]);
        } catch (\Exception $e) {

            Log::error('TimeSlot Delete Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'id' => $id
            ]);

            return response()->json([
                'message' => 'Failed to delete time slot',
                'error' => $e->getMessage()
            ], 500);
        }
    }


}
