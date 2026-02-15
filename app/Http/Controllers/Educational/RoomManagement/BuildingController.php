<?php

namespace App\Http\Controllers\Educational\RoomManagement;

use App\Http\Controllers\Controller;
use App\Models\Educational\RoomManagement\Building;
use App\Models\Educational\RoomManagement\Floor;
use App\Models\Educational\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;



class BuildingController extends Controller
{
    public function index()
    {
        $buildings = Building::withCount(['floors'])->get()->map(function($building) {
            // Manually get room count since it's nested
            $building->rooms_count = DB::table('rooms')
                ->join('floors', 'floors.id', '=', 'rooms.floor_id')
                ->where('floors.building_id', $building->id)
                ->count();
            return $building;
        });

        return Inertia::render('Educational/RoomManagement/Buildings/Index', [
            'buildings' => $buildings,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'floors'      => 'required|integer|min:1|max:50',
            'description' => 'nullable|string',
            'address'     => 'nullable|string',
        ]);

        $building = Building::create($validated);

        // Auto-generate floors if requested? (Optional enhancement)
        for ($i = 1; $i <= $validated['floors']; $i++) {
            Floor::create([
                'building_id'  => $building->id,
                'floor_number' => $i,
                'name'         => "Floor $i",
                'width'        => 10, // Default width
                'height'       => 10, // Default height
            ]);
        }

        return back()->with('success', "Building '{$building->name}' and {$validated['floors']} floors created successfully.");
    }

    public function update(Request $request, Building $building)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'floors'      => 'required|integer|min:1|max:50',
            'description' => 'nullable|string',
            'address'     => 'nullable|string',
        ]);

        $building->update($validated);

        return back()->with('success', 'Building updated successfully.');
    }

    public function destroy(Building $building)
    {
        // Delete associated floors and rooms will depend on DB constraints
        // but for safety let's just let it handle it via cascade or restrict
        $building->delete();
        return back()->with('success', 'Building deleted.');
    }

    public function overview($id)
    {
        $building = Building::findOrFail($id);
        $floors = Floor::where('building_id', $id)
            ->with(['rooms' => function($q) {
                $q->orderBy('name');
            }])
            ->orderBy('floor_number', 'desc')
            ->get();

        return inertia('Educational/RoomManagement/Buildings/Overview', [
            'building' => $building,
            'floors'   => $floors
        ]);
    }
}
