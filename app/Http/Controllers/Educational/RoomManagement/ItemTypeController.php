<?php

namespace App\Http\Controllers\Educational\RoomManagement;

use App\Http\Controllers\Controller;
use App\Models\Educational\RoomManagement\ItemType;
use App\Models\Educational\RoomManagement\Room;
use App\Models\Educational\RoomManagement\RoomItem;
use Illuminate\Http\Request;
use Inertia\Inertia;


class ItemTypeController extends Controller
{
    public function index(Request $request)
    {
        $itemTypes = ItemType::all();

        if ($request->wantsJson()) {
            return $itemTypes;
        }

        return Inertia::render('Educational/RoomManagement/Items/Index', [
            'item_types' => $itemTypes,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
        ]);

        ItemType::create($data);

        return back()->with('success', 'Item type created successfully.');
    }

    public function update(Request $request, ItemType $item_type)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
        ]);

        $item_type->update($data);

        return back()->with('success', 'Item type updated successfully.');
    }

    public function destroy(ItemType $type)
    {
        $type->delete();
        
        return back()->with('success', 'Item type deleted.');
    }
}
