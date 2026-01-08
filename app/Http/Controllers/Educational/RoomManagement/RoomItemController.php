<?php

namespace App\Http\Controllers\Educational\RoomManagement;

use App\Http\Controllers\Controller;
use App\Models\Educational\RoomManagement\RoomItem;
use Illuminate\Http\Request;

class RoomItemController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'item_type_id' => 'required|exists:item_types,id',
            'x' => 'nullable|integer',
            'y' => 'nullable|integer',
            'width' => 'integer',
            'height' => 'integer',
            'rotation' => 'integer',
        ]);

        return RoomItem::create($request->all());
    }

    public function update(Request $request, RoomItem $item)
    {
        $item->update($request->all());
        return response()->json($item);
    }

    public function destroy(RoomItem $item)
    {
        $item->delete();
        return response()->json(['success' => true]);
    }
}
