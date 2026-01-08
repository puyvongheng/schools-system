<?php

namespace App\Http\Controllers\Educational\RoomManagement;

use App\Http\Controllers\Controller;
use App\Models\Educational\RoomManagement\Room;
use App\Models\Educational\RoomManagement\Floor;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RoomController extends Controller
{
    public function index($floorId)
    {
        return Inertia::render('Educational/RoomManagement/Rooms/Index', [
            'floor' => Floor::findOrFail($floorId),
            'rooms' => Room::where('floor_id', $floorId)->get(),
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
}
