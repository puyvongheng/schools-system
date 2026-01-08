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
    /**
     * Display all item types.
     * - If called via browser, return Inertia page.
     * - If called via Axios (AJAX), return JSON.
     */
    public function index(Request $request)
    {
        $itemTypes = ItemType::all();

        // If request expects JSON (Axios), return JSON only
        if ($request->wantsJson()) {
            return $itemTypes;
        }


        return Inertia::render('Educational/RoomManagement/Items/Index', [
            'item_types' => $itemTypes,
        ]);
    }

    /**
     * Store a new item type.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
        ]);

        $type = ItemType::create($data);

        return response()->json($type, 201);
    }

    /**
     * Update an existing item type.
     */
    public function update(Request $request, ItemType $type)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
        ]);

        $type->update($data);
        return response()->json($type);
    }

    /**
     * Delete item type.
     */
    public function destroy(ItemType $type)
    {
        $type->delete();
        return response()->json(['success' => true]);
    }
}
