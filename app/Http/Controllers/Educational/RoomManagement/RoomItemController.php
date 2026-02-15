<?php

namespace App\Http\Controllers\Educational\RoomManagement;

use App\Http\Controllers\Controller;
use App\Models\Educational\RoomManagement\RoomItem;
use Illuminate\Http\Request;

class RoomItemController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_id'      => 'required|exists:rooms,id',
            'item_type_id' => 'required|exists:item_types,id',
            'x'            => 'required|integer|min:0',
            'y'            => 'required|integer|min:0',
            'width'        => 'nullable|integer|min:1',
            'height'       => 'nullable|integer|min:1',
            'rotation'     => 'nullable|integer|min:0|max:360',
            'code'         => 'nullable|string|max:100',
        ]);

        $item = RoomItem::create($validated);

        return response()->json($item, 201);
    }

    public function update(Request $request, RoomItem $item)
    {
        $validated = $request->validate([
            'x'            => 'sometimes|required|integer|min:0',
            'y'            => 'sometimes|required|integer|min:0',
            'width'        => 'sometimes|required|integer|min:1',
            'height'       => 'sometimes|required|integer|min:1',
            'rotation'     => 'sometimes|required|integer|min:0|max:360',
            'code'         => 'nullable|string|max:100',
        ]);

        $item->update($validated);

        return response()->json($item);
    }

    public function destroy(RoomItem $item)
    {
        $item->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Item removed from room.'
        ]);
    }
}
