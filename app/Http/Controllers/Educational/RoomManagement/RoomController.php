<?php

namespace App\Http\Controllers\Educational\RoomManagement;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\RoomManagement\Room;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $query = Room::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // 🔃 Sorting
        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['id', 'name', 'created_at'];
            $field = in_array($request->sort_field, $allowedSorts) ? $request->sort_field : 'id';
            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';
            $query->orderBy($field, $order);
        } else {
            $query->orderBy('id', 'desc');
        }

        $rooms = $query->paginate(10)->withQueryString();

        return Inertia::render('Educational/RoomManagement/Rooms/Index', [
            'rooms' => $rooms,
            'filters' => $request->only(['search', 'sort_field', 'sort_order']),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:rooms,name',
        ]);

        try {
            Room::create($request->all());
            return redirect()->back()->with('success', 'បានបង្កើតបន្ទប់ជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to store room: " . $e->getMessage());
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការបង្កើតបន្ទប់ ❌');
        }
    }

    public function update(Request $request, Room $room)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:rooms,name,' . $room->id,
        ]);

        try {
            $room->update($request->all());
            return redirect()->back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពបន្ទប់ជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to update room: " . $e->getMessage());
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាពបន្ទប់ ❌');
        }
    }

    public function destroy(Room $room)
    {
        try {
            $room->delete();
            return redirect()->back()->with('success', 'បានលុបបន្ទប់ជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to delete room: " . $e->getMessage());
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការលុបបន្ទប់ ❌');
        }
    }
}
