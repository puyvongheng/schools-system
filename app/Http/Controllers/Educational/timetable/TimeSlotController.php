<?php
namespace App\Http\Controllers\Educational\timetable;
use App\Http\Controllers\Controller;
use App\Models\Educational\Timetable\{StudyShift, TimeSlot};
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;

class TimeSlotController extends Controller
{
    public function index()
    {
        try {
            $timeSlots = TimeSlot::with([
                'shift:id,name',
            ])->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'session_day' => trim($item->session_day),
                        'session_time_start' => substr($item->session_time_start, 0, 5),
                        'session_time_end' => substr($item->session_time_end, 0, 5),
                        'is_active' => $item->is_active,
                        'shift' => $item->shift,
                    ];
                });

            $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'time_slot')
                ->with('causer')
                ->latest()
                ->take(20)
                ->get()
                ->map(fn($a) => [
                    'id'          => $a->id,
                    'description' => $a->description,
                    'event'       => $a->event,
                    'causer_name' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                    'subject_id'  => $a->subject_id,
                    'properties'  => $a->properties,
                    'created_at'  => $a->created_at?->format('d/m/Y H:i'),
                ]);

            return Inertia::render('Educational/timetables/TimeSlotIndex', [
                'timeSlots' => $timeSlots,
                'shifts' => StudyShift::select('id', 'name')->get(),
                'days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                'activities' => $activities,
            ]);
        } catch (\Exception $e) {
            Log::error("Error loading time slot index: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }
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
                'slot_type' => 'nullable|string|max:50',
                'label' => 'nullable|string|max:100',
                'session_day' => 'required|string',
                'session_time_start' => 'required|date_format:H:i',
                'session_time_end' => 'required|date_format:H:i',
                'is_active' => 'boolean'
            ]);

            $exists = TimeSlot::where('shift_id', $data['shift_id'])
                ->where('session_day', $data['session_day'])
                ->where('session_time_start', $data['session_time_start'])
                ->where('session_time_end', $data['session_time_end'])
                ->exists();

            if ($exists) {
                return response()->json([
                    'message' => 'ចន្លោះពេលនេះមានរួចហើយ ⚠️'
                ], 422);
            }

            $slot = TimeSlot::create($data);
            return response()->json([
                'message' => 'ចន្លោះពេលត្រូវបានបង្កើតដោយជោគជ័យ ✅',
                'data' => $slot
            ], 201);
        } catch (\Exception $e) {
            Log::error('TimeSlot Store Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);
            return response()->json([
                'message' => 'បរាជ័យក្នុងការបង្កើតចន្លោះពេល ❌',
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
                'slot_type' => 'nullable|string|max:50',
                'session_day' => 'required|string',
                'session_time_start' => 'required|date_format:H:i',
                'session_time_end' => 'required|date_format:H:i',
                'is_active' => 'boolean'
            ]);

            $exists = TimeSlot::where('shift_id', $data['shift_id'])
                ->where('session_day', $data['session_day'])
                ->where('session_time_start', $data['session_time_start'])
                ->where('session_time_end', $data['session_time_end'])
                ->where('id', '!=', $id)
                ->exists();

            if ($exists) {
                return response()->json([
                    'message' => 'ចន្លោះពេលនេះមានរួចហើយ ⚠️'
                ], 422);
            }

            $slot->update($data);

            return response()->json([
                'message' => 'ចន្លោះពេលត្រូវបានធ្វើបច្ចុប្បន្នភាពដោយជោគជ័យ ✅',
                'data' => $slot
            ]);
        } catch (\Exception $e) {
            Log::error('TimeSlot Update Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'id' => $id,
                'request' => $request->all()
            ]);

            return response()->json([
                'message' => 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌',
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
                'message' => 'ចន្លោះពេលត្រូវបានលុបដោយជោគជ័យ ✅'
            ]);
        } catch (\Exception $e) {
            Log::error('TimeSlot Delete Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'id' => $id
            ]);

            return response()->json([
                'message' => 'បរាជ័យក្នុងការលុប ❌',
                'error' => $e->getMessage()
            ], 500);
        }
    }


}
