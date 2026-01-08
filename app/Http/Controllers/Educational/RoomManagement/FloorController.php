<?php

namespace App\Http\Controllers\Educational\RoomManagement;

use App\Http\Controllers\Controller;
use App\Models\Educational\RoomManagement\Floor;
use App\Models\Educational\RoomManagement\Building;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FloorController extends Controller
{
    public function index($buildingId)
    {
        return Inertia::render('Educational/RoomManagement/Floors/Index', [
            'building' => Building::findOrFail($buildingId),
            'floors'   => Floor::where('building_id', $buildingId)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'building_id'  => 'required|exists:buildings,id',
            'name'         => 'required|string',
            'floor_number' => 'required|integer',
            'width'        => 'required|integer',
            'height'       => 'required|integer',
        ]);

        Floor::create($request->all());

        return back()->with('success', 'Floor created.');
    }

    public function update(Request $request, Floor $floor)
    {
        $request->validate([
            'name'         => 'required|string',
            'floor_number' => 'required|integer',
            'width'        => 'required|integer',
            'height'       => 'required|integer',
        ]);

        $floor->update($request->all());

        return back()->with('success', 'Floor updated.');
    }

    public function destroy(Floor $floor)
    {
        $floor->delete();
        return back()->with('success', 'Floor deleted.');
    }
}
