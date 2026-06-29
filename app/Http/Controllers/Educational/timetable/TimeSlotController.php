<?php

namespace App\Http\Controllers\Educational\timetable;

use App\Http\Controllers\Controller;
use App\Models\Educational\Timetable\StudyShift;
use App\Models\Educational\Timetable\TimeSlot;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class TimeSlotController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:timetables.timetables.view', only: ['index', 'pdf']),
            new Middleware('permission:timetables.timetables.create', only: ['store']),
            new Middleware('permission:timetables.timetables.edit', only: ['update']),
            new Middleware('permission:timetables.timetables.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        try {
            $timeSlots = $this->filterTimeSlots($request)->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'session_day' => $item->session_day?->value,

                        'session_time_start' => substr($item->session_time_start, 0, 5),
                        'session_time_end' => substr($item->session_time_end, 0, 5),
                        'is_active' => $item->is_active,
                        'shift' => $item->shift,
                    ];
                });

            $activities = [];
            if (\Illuminate\Support\Facades\Auth::user()?->can('system.activitylogs.view')) {
                $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'time_slot')
                    ->with('causer')
                    ->latest()
                    ->take(10)
                    ->get()
                    ->map(fn ($a) => [
                        'id' => $a->id,
                        'description' => $a->description,
                        'event' => $a->event,
                        // 👇 user info (causer)
                        'causer_id' => $a->causer_id,
                        'causer_type' => class_basename($a->causer_type),
                        'causer_name' => $a->causer ? ($a->causer->userInformation?->full_name ?? $a->causer->name) : 'System',
                        'causer_avatar' => $a->causer?->userInformation?->avatar,

                        'subject_id' => $a->subject_id,
                        'properties' => $a->properties,
                        'created_at' => $a->created_at?->format('d/m/Y H:i'),
                    ]);
            }

            return Inertia::render('Educational/timetables/TimeSlotIndex', [
                'timeSlots' => $timeSlots,
                'shifts' => StudyShift::select('id', 'name')->get(),
                'days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                'filters' => $request->only(['search', 'shift_id', 'sort_field', 'sort_order']),
                'activities' => $activities,
            ]);
        } catch (\Exception $e) {
            Log::error('Error loading time slot index: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }
    }

    private function filterTimeSlots(Request $request)
    {
        $query = TimeSlot::with(['shift:id,name']);

        if ($request->filled('search')) {
            $query->where('session_day', 'like', '%'.$request->search.'%')
                ->orWhere('session_time_start', 'like', '%'.$request->search.'%')
                ->orWhere('session_time_end', 'like', '%'.$request->search.'%')
                ->orWhereHas('shift', function ($q) use ($request) {
                    $q->where('name', 'like', '%'.$request->search.'%');
                });
        }

        if ($request->filled('shift_id')) {
            $query->where('shift_id', $request->shift_id);
        }

        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['id', 'session_day', 'session_time_start', 'session_time_end', 'shift_id'];
            $field = in_array($request->sort_field, $allowedSorts) ? $request->sort_field : 'id';
            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';
            $query->orderBy($field, $order);
        } else {
            $query->orderBy('id', 'asc');
        }

        return $query;
    }

    public function pdf(Request $request)
    {
        $timeSlots = $this->filterTimeSlots($request)->get();

        $html = view('Educational.pdf.timetable.time_slots', [
            'timeSlots' => $timeSlots,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date' => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-P',
        ]);

        $mpdf->SetTitle('របាយការណ៍បញ្ជីចន្លោះពេលសិក្សា');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('time_slots_report.pdf', 'I');
    }

    private function formatTime($value)
    {
        if (! $value) {
            return null;
        }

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
                'shift_id' => 'required|exists:academic_study_shifts,id',
                'slot_type' => 'nullable|string|max:50',
                'label' => 'nullable|string|max:100',
                'session_day' => 'required|string',
                'session_time_start' => 'required|date_format:H:i',
                'session_time_end' => 'required|date_format:H:i',
                'is_active' => 'boolean',
            ]);

            $exists = TimeSlot::where('shift_id', $data['shift_id'])
                ->where('session_day', $data['session_day'])
                ->where('session_time_start', $data['session_time_start'])
                ->where('session_time_end', $data['session_time_end'])
                ->exists();

            if ($exists) {
                return back()->with('error', 'ចន្លោះពេលនេះមានរួចហើយ ⚠️');
            }

            $slot = TimeSlot::create($data);

            return back()->with('success', 'ចន្លោះពេលត្រូវបានបង្កើតដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('TimeSlot Store Error: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);

            return back()->with('error', 'បរាជ័យក្នុងការបង្កើតចន្លោះពេល ❌');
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
                'shift_id' => 'required|exists:academic_study_shifts,id',
                'slot_type' => 'nullable|string|max:50',
                'session_day' => 'required|string',
                'session_time_start' => 'required|date_format:H:i',
                'session_time_end' => 'required|date_format:H:i',
                'is_active' => 'boolean',
            ]);

            $exists = TimeSlot::where('shift_id', $data['shift_id'])
                ->where('session_day', $data['session_day'])
                ->where('session_time_start', $data['session_time_start'])
                ->where('session_time_end', $data['session_time_end'])
                ->where('id', '!=', $id)
                ->exists();

            if ($exists) {
                return back()->with('error', 'ចន្លោះពេលនេះមានរួចហើយ ⚠️');
            }

            $slot->update($data);

            return back()->with('success', 'ចន្លោះពេលត្រូវបានធ្វើបច្ចុប្បន្នភាពដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('TimeSlot Update Error: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'id' => $id,
                'request' => $request->all(),
            ]);

            return back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌');
        }
    }

    public function destroy($id)
    {
        try {
            $slot = TimeSlot::findOrFail($id);
            $slot->delete();

            return back()->with('success', 'ចន្លោះពេលត្រូវបានលុបដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('TimeSlot Delete Error: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'id' => $id,
            ]);

            return back()->with('error', 'បរាជ័យក្នុងការលុប ❌');
        }
    }
}
