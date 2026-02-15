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
        $building = Building::findOrFail($buildingId);
        $floors = Floor::where('building_id', $buildingId)
            ->withCount('rooms')
            ->orderBy('floor_number', 'asc')
            ->get();

        return Inertia::render('Educational/RoomManagement/Floors/Index', [
            'building' => $building,
            'floors'   => $floors,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'building_id'  => 'required|exists:buildings,id',
            'name'         => 'required|string|max:255',
            'floor_number' => 'required|integer|min:-2|max:100', // support basements
            'width'        => 'required|integer|min:2|max:50',
            'height'       => 'required|integer|min:2|max:50',
            'description'  => 'nullable|string',
        ]);

        Floor::create($validated);

        return back()->with('success', "Floor '{$validated['name']}' created successfully.");
    }

    public function update(Request $request, Floor $floor)
    {
        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'floor_number' => 'required|integer|min:-2|max:100',
            'width'        => 'required|integer|min:2|max:50',
            'height'       => 'required|integer|min:2|max:50',
            'description'  => 'nullable|string',
        ]);

        $floor->update($validated);

        return back()->with('success', 'Floor updated successfully.');
    }

    public function destroy(Floor $floor)
    {
        $floor->delete();
        return back()->with('success', 'Floor deleted.');
    }
}
