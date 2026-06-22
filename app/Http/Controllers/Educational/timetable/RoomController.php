<?php

namespace App\Http\Controllers\Educational\Timetable;

use App\Http\Controllers\Controller;
use App\Models\Educational\Timetable\Room;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;

class RoomController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:timetables.rooms.view', only: ['index', 'pdf', 'csv', 'excle']),
            new Middleware('permission:timetables.rooms.create', only: ['store']),
            new Middleware('permission:timetables.rooms.edit', only: ['update', 'updateStatus']),
            new Middleware('permission:timetables.rooms.delete', only: ['destroy', 'batchDestroy']),
        ];
    }

    public function index(Request $request)
    {
        $rooms = Room::query()
            ->when($request->search, fn ($q) => $q->where('name', 'like', "%{$request->search}%"))
            ->orderBy(
                in_array($request->sort_field, ['id', 'name', 'created_at']) ? $request->sort_field : 'id',
                $request->sort_order === 'ascend' ? 'asc' : 'desc'
            )
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        $activities = [];
        if (\Illuminate\Support\Facades\Auth::user()?->can('system.activitylogs.view')) {
            $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'room')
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

                    'properties' => $a->properties,
                    'created_at' => $a->created_at?->format('d/m/Y H:i'),
                ]);
        }

        return inertia('Educational/Rooms/Index', [
            'rooms' => $rooms,
            'filters' => $request->only(['search', 'sort_field', 'sort_order', 'per_page']),
            'activities' => $activities,
        ]);
    }

    public function pdf(Request $request)
    {
        $rooms = Room::query()
            ->when($request->search, fn ($q) => $q->where('name', 'like', "%{$request->search}%"))
            ->orderBy(
                in_array($request->sort_field, ['id', 'name', 'created_at']) ? $request->sort_field : 'id',
                $request->sort_order === 'ascend' ? 'asc' : 'desc'
            )
            ->get();

        $html = view('Educational.pdf.room.rooms', [
            'rooms' => $rooms,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date' => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-P',
        ]);

        $mpdf->SetTitle('របាយការណ៍បញ្ជីបន្ទប់');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('rooms_report.pdf', 'I');
    }

    public function store(Request $request)
    {
        Room::create($request->validate(['name' => 'required|string|max:255|unique:rooms,name']));

        return back()->with('success', 'បានបង្កើតបន្ទប់ជោគជ័យ ✅');
    }

    public function update(Request $request, Room $room)
    {
        $room->update($request->validate(['name' => "required|string|max:255|unique:rooms,name,{$room->id}"]));

        return back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពបន្ទប់ជោគជ័យ ✅');
    }

    public function destroy(Room $room)
    {
        $room->delete();

        return back()->with('success', 'បានលុបបន្ទប់ជោគជ័យ ✅');
    }

    public function batchDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:timetables_rooms,id',
        ]);

        try {
            Room::whereIn('id', $validated['ids'])->delete();

            return back()->with('success', 'បានលុបបន្ទប់ដែលបានជ្រើសរើសដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to batch delete rooms: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការលុบบន្ទប់ ❌');
        }
    }
}
