<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Educational\RoomManagement\BuildingController;
use App\Http\Controllers\Educational\RoomManagement\FloorController;
use App\Http\Controllers\Educational\RoomManagement\RoomController;
use App\Http\Controllers\Educational\RoomManagement\RoomItemController;
use App\Http\Controllers\Educational\RoomManagement\ItemTypeController;
Route::prefix('educational/room-management')->middleware(['auth'])->group(function () {


Route::get('/buildings', [BuildingController::class, 'index']);
Route::post('/buildings', [BuildingController::class, 'store']);
Route::put('/buildings/{building}', [BuildingController::class, 'update']);
Route::delete('/buildings/{building}', [BuildingController::class, 'destroy']);

Route::get(
'/buildings/{building}/overview',
[BuildingController::class, 'overview']
);


/* ----------------------
* Floors
* ---------------------- */

// List floors for a single building
Route::get('/buildings/{building}/floors', [FloorController::class, 'index']);

// Create / Update / Delete floors
Route::post('/floors', [FloorController::class, 'store']);
Route::put('/floors/{floor}', [FloorController::class, 'update']);
Route::delete('/floors/{floor}', [FloorController::class, 'destroy']);


/* ----------------------
* Rooms
* ---------------------- */

// List rooms inside a floor
Route::get('/floors/{floor}/rooms', [RoomController::class, 'index']);

// Create / Update / Delete rooms
Route::post('/rooms', [RoomController::class, 'store']);
Route::put('/rooms/{room}', [RoomController::class, 'update']);
Route::delete('/rooms/{room}', [RoomController::class, 'destroy']);

/* ----------------------
* Room Designer Canvas
* ---------------------- */

Route::get('/rooms/{room}/canvas', function ($room) {
$roomModel = \App\Models\Educational\RoomManagement\Room::with('items')->findOrFail($room);

return inertia('Educational/RoomManagement/Rooms/Canvas', [
'room' => $roomModel,
'items' => $roomModel->items()->with('itemType')->get()->map(function ($i) {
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
});

/* ----------------------
* Room Items CRUD
* ---------------------- */

Route::post('/room-items', [RoomItemController::class, 'store']);
Route::put('/room-items/{item}', [RoomItemController::class, 'update']);
Route::delete('/room-items/{item}', [RoomItemController::class, 'destroy']);

// Optional: list items (filtered by room)
Route::get('/room-items', function (\Illuminate\Http\Request $request) {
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
});

Route::resource('item-types', ItemTypeController::class)
->only(['index', 'store', 'update', 'destroy']);
});