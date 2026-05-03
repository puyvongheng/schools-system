<?php

namespace App\Http\Controllers\Educational\Room;

use App\Http\Controllers\Controller;
use App\Models\Educational\Room\Room;
use Illuminate\Http\Request;
use App\Services\PdfService;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $rooms = Room::query()
            ->when($request->search, fn($q) => $q->where('name', 'like', "%{$request->search}%"))
            ->orderBy(
                in_array($request->sort_field, ['id', 'name', 'created_at']) ? $request->sort_field : 'id',
                $request->sort_order === 'ascend' ? 'asc' : 'desc'
            )
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'room')
            ->with('causer')
            ->latest()
            ->take(20)
            ->get()
            ->map(fn($a) => [
                'id' => $a->id,
                'description' => $a->description,
                'event' => $a->event,
                'causer_name' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                'properties' => $a->properties,
                'created_at' => $a->created_at?->format('d/m/Y H:i'),
            ]);

        return inertia('Educational/Rooms/Index', [
            'rooms' => $rooms,
            'filters' => $request->only(['search', 'sort_field', 'sort_order', 'per_page']),
            'activities' => $activities,
        ]);
    }

    public function pdf(Request $request)
    {
        $rooms = Room::query()
            ->when($request->search, fn($q) => $q->where('name', 'like', "%{$request->search}%"))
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
}
