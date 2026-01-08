<?php

namespace App\Http\Controllers\Educational\RoomManagement;

use App\Http\Controllers\Controller;
use App\Models\Educational\RoomManagement\Building;
use App\Models\Educational\RoomManagement\Floor;
use App\Models\Educational\School;
use Illuminate\Http\Request;
use Inertia\Inertia;



class BuildingController extends Controller
{
    public function index()
    {
        return Inertia::render('Educational/RoomManagement/Buildings/Index', [
            'buildings' => Building::with('school')->get(),
            'schools'   => School::all(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'      => 'required|string',
            'school_id' => 'nullable|exists:schools,id',
            'floors'    => 'required|integer|min:1',
        ]);

        Building::create($request->all());

        return back()->with('success', 'Building created.');
    }

    public function update(Request $request, Building $building)
    {
        $request->validate([
            'name'      => 'required|string',
            'school_id' => 'nullable|exists:schools,id',
            'floors'    => 'required|integer|min:1',
        ]);

        $building->update($request->all());

        return back()->with('success', 'Building updated.');
    }

    public function destroy(Building $building)
    {
        $building->delete();
        return back()->with('success', 'Building deleted.');
    }

    public function overview($id)
    {
        $building = Building::findOrFail($id);
        $floors = Floor::where('building_id', $id)
            ->with('rooms')
            ->orderBy('floor_number', 'desc')
            ->get();

        return inertia('Educational/RoomManagement/Buildings/Overview', [
            'building' => $building,
            'floors' => $floors
        ]);
    }
}
