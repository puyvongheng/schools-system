<?php
namespace App\Http\Controllers\Educational\timetable;
use App\Http\Controllers\Controller;
use App\Models\Educational\Timetable\StudyShift;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;

class StudyShiftController extends Controller
{

    public function index(Request $request)
    {
        try {
            $query = StudyShift::query();

            if ($request->search) {
                $query->where('name', 'like', '%' . $request->search . '%');
            }

            if ($request->sort_field && $request->sort_order) {
                $order = $request->sort_order == 'descend' ? 'desc' : 'asc';
                $query->orderBy($request->sort_field, $order);
            } else {
                $query->latest();
            }

            $studyShifts = $query->paginate($request->per_page ?? 10)->withQueryString();

            // Load recent activity logs for this model
            $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'study_shift')
                ->with('causer')
                ->latest()
                ->take(20)
                ->get()
                ->map(fn($a) => [
                    'id' => $a->id,
                    'description' => $a->description,
                    'event' => $a->event,
                    'causer_name' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                    'subject_id' => $a->subject_id,
                    'properties' => $a->properties,
                    'created_at' => $a->created_at?->format('d/m/Y H:i'),
                ]);

            return Inertia::render('Educational/timetables/StudyShiftIndex', [
                'studyShifts' => $studyShifts,
                'filters' => $request->only(['search', 'sort_field', 'sort_order']),
                'activities' => $activities,
            ]);
        } catch (\Exception $e) {
            Log::error("Error loading study shift index: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }
    }


    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => 'required|string',
            ]);

            $exists = StudyShift::where('name', $data['name'])->exists();
            if ($exists) {
                return redirect()->back()->with('error', 'វេនសិក្សានេះមានរួចហើយ ⚠️');
            }

            $shift = StudyShift::create($data);
            return redirect()->back()->with('success', 'វេនសិក្សាត្រូវបានបង្កើតដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to store study shift: " . $e->getMessage(), ['request' => $request->all()]);
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការបង្កើតវេនសិក្សា ❌');
        }
    }

    public function show($id)
    {
        try {
            return StudyShift::findOrFail($id);
        } catch (\Exception $e) {
            Log::error("Failed to show study shift: " . $e->getMessage(), ['id' => $id]);
            return response()->json(['error' => 'Not found'], 404);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $shift = StudyShift::findOrFail($id);
            $data = $request->validate([
                'name' => 'required|string',
            ]);

            $exists = StudyShift::where('name', $data['name'])
                ->where('id', '!=', $id)
                ->exists();
            if ($exists) {
                return redirect()->back()->with('error', 'ឈ្មោះវេនសិក្សានេះមានរួចហើយ ⚠️');
            }

            $shift->update($data);
            return redirect()->back()->with('success', 'វេនសិក្សាត្រូវបានធ្វើបច្ចុប្បន្នភាពដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to update study shift: " . $e->getMessage(), ['id' => $id, 'request' => $request->all()]);
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌');
        }
    }

    public function destroy($id)
    {
        try {
            StudyShift::findOrFail($id)->delete();
            return redirect()->back()->with('success', 'វេនសិក្សាត្រូវបានលុបដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to delete study shift: " . $e->getMessage(), ['id' => $id]);
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការលុប ❌');
        }
    }
}
