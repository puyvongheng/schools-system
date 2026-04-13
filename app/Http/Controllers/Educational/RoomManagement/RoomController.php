<?php

namespace App\Http\Controllers\Educational\RoomManagement;

use App\Http\Controllers\Controller;
use App\Models\Educational\RoomManagement\{Room,Floor};
use Illuminate\Http\Request;
use Inertia\Inertia;

class RoomController extends Controller
{
    public function index($floorId)
    {
        $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'room')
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

        return Inertia::render('Educational/RoomManagement/Rooms/Index', [
            'floor' => Floor::findOrFail($floorId),
            'rooms' => Room::where('floor_id', $floorId)->get(),
            'activities' => $activities,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'floor_id' => 'required|exists:floors,id',
            'name' => 'required|string',
            'x' => 'nullable|integer',
            'y' => 'nullable|integer',
            'width' => 'required|integer',
            'height' => 'required|integer',
        ]);
        Room::create($request->all());
        return back()->with('success', 'Room created.');
    }

    public function update(Request $request, Room $room)
    {
        $room->update($request->all());
        return back()->with('success', 'Room updated.');
    }

    public function destroy(Room $room)
    {
        $room->delete();
        return back()->with('success', 'Room deleted.');
    }

    public function designCanvas($id)
    {
        $room = Room::with('items')->findOrFail($id);
        
        return inertia('Educational/RoomManagement/Rooms/Canvas', [
            'room' => $room,
            'items' => $room->items()->with('itemType')->get()->map(function ($i) {
                return [
                    'id' => $i->id,
                    'room_id' => $i->room_id,
                    'item_type_id' => $i->item_type_id,
                    'type_name' => $i->itemType->name ?? '',
                    'icon' => $i->itemType->icon ?? null,
                    'x' => $i->x,
                    'y' => $i->y,
                    'width' => $i->width,
                    'height' => $i->height,
                    'rotation' => $i->rotation,
                    'code' => $i->code,
                ];
            }),
            'item_types' => \App\Models\Educational\RoomManagement\ItemType::all(),
        ]);
    }

    public function items(Request $request)
    {
        return \App\Models\Educational\RoomManagement\RoomItem::with(['room', 'itemType'])
            ->when($request->room_id, fn($q) => $q->where('room_id', $request->room_id))
            ->get()
            ->map(fn($i) => [
                'id' => $i->id,
                'room_id' => $i->room_id,
                'room' => ['name' => $i->room->name],
                'item_type_id' => $i->item_type_id,
                'type_name' => $i->itemType->name ?? '',
                'code' => $i->code,
                'x' => $i->x,
                'y' => $i->y,
                'width' => $i->width,
                'height' => $i->height,
                'rotation' => $i->rotation,
            ]);
    }
}
