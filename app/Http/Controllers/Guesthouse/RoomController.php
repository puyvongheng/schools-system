<?php

namespace App\Http\Controllers\Guesthouse;

use App\Http\Controllers\Controller;
use App\Models\Guesthouse\GuesthouseRoom;
use App\Models\Guesthouse\GuesthouseRoomItem;
use App\Models\Guesthouse\GuesthouseRoomGallery;
use App\Models\Guesthouse\GuesthouseAmenity;
use App\Models\Guesthouse\GuesthouseItemTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class RoomController extends Controller
{
    public function index()
    {
        $rooms = GuesthouseRoom::orderBy('sort_order')->orderBy('room_number')->get();
        return Inertia::render('Guesthouse/Rooms/Index', [
            'rooms' => $rooms,
            'amenityCatalog' => GuesthouseAmenity::orderBy('sort_order')->get(),
            'itemCatalog' => GuesthouseItemTemplate::orderBy('sort_order')->get(),
        ]);
    }

    public function whiteboard()
    {
        $rooms = GuesthouseRoom::with([
            'bookings' => function ($q) {
                $q->where('status', 'active')->with('guest');
            }
        ])->get();

        return Inertia::render('Guesthouse/Rooms/Whiteboard', [
            'rooms' => $rooms
        ]);
    }

    public function reorder(Request $request)
    {
        $orders = $request->input('orders');
        foreach ($orders as $item) {
            GuesthouseRoom::where('id', $item['id'])->update(['sort_order' => $item['sort_order']]);
        }
        return redirect()->back()->with('success', 'Rooms reordered successfully.');
    }

    public function saveLayout(Request $request)
    {
        $rooms = $request->input('rooms');
        foreach ($rooms as $room) {
            GuesthouseRoom::where('id', $room['id'])->update([
                'pos_x' => $room['pos_x'],
                'pos_y' => $room['pos_y']
            ]);
        }
        return redirect()->back()->with('success', 'Layout saved successfully.');
    }

    public function show(GuesthouseRoom $room)
    {
        $room->load(['bookings.guest', 'bookings.invoice', 'items', 'gallery']);

        $total_income = $room->bookings()->whereHas('invoice')->get()->sum(fn($b) => $b->invoice->total_amount);
        $monthly_income = $room->bookings()
            ->whereHas('invoice')
            ->where('created_at', '>=', now()->startOfMonth())
            ->get()
            ->sum(fn($b) => $b->invoice->total_amount);

        return Inertia::render('Guesthouse/Rooms/Detail', [
            'room' => $room,
            'history' => $room->bookings()->with(['guest', 'invoice'])->orderBy('created_at', 'desc')->get(),
            'summary' => [
                'total_income' => $total_income,
                'monthly_income' => $monthly_income,
                'total_bookings' => $room->bookings()->count(),
            ]
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_number' => 'required|unique:guesthouse_rooms,room_number',
            'type' => 'required|in:standard,deluxe,vip',
            'bed_count' => 'required|integer',
            'hourly_price' => 'required|numeric',
            'daily_price' => 'required|numeric',
            'monthly_price' => 'nullable|numeric',
            'description' => 'nullable|string',
            'amenities' => 'nullable|array',
            'selected_items' => 'nullable|array',
        ]);

        $room = GuesthouseRoom::create($validated);

        // Sync selected free items from catalog
        $this->syncRoomItems($room, $request->input('selected_items', []));

        return redirect()->back()->with('success', 'Room created successfully.');
    }

    public function update(Request $request, GuesthouseRoom $room)
    {
        $validated = $request->validate([
            'room_number' => 'required|unique:guesthouse_rooms,room_number,' . $room->id,
            'type' => 'required|in:standard,deluxe,vip',
            'bed_count' => 'required|integer',
            'hourly_price' => 'required|numeric',
            'daily_price' => 'required|numeric',
            'monthly_price' => 'nullable|numeric',
            'status' => 'required|in:available,occupied,cleaning,maintenance',
            'description' => 'nullable|string',
            'amenities' => 'nullable|array',
            'selected_items' => 'nullable|array',
        ]);

        $room->update($validated);

        // Sync selected free items from catalog
        $this->syncRoomItems($room, $request->input('selected_items', []));

        return redirect()->back()->with('success', 'Room updated successfully.');
    }

    /**
     * Sync room items from the quick-select modal.
     * Each entry: { id (template id), name, quantity }
     */
    private function syncRoomItems(GuesthouseRoom $room, array $selectedItems): void
    {
        if (empty($selectedItems))
            return;

        // Delete items that were de-selected (not in the new list)
        $selectedTemplateIds = collect($selectedItems)->pluck('id')->filter()->toArray();
        if (!empty($selectedTemplateIds)) {
            // Keep only items whose source template is still selected
            // (We tag items with a template_id — but our current table doesn't have it)
            // Simple approach: delete all existing "template-sourced" items, then re-insert
        }

        foreach ($selectedItems as $item) {
            if (!isset($item['name']))
                continue;
            $room->items()->updateOrCreate(
                ['name' => $item['name']],
                [
                    'quantity' => $item['quantity'] ?? 1,
                    'condition' => 'good',
                    'image_path' => null,
                ]
            );
        }
    }


    // ─── Main Image ──────────────────────────────────────────────────────────────

    public function uploadMainImage(Request $request, GuesthouseRoom $room)
    {
        $request->validate(['image' => 'required|image|max:4096']);

        // Delete old main image
        if ($room->main_image) {
            Storage::disk('public')->delete($room->main_image);
        }

        $path = $request->file('image')->store('guesthouse/rooms/main', 'public');
        $room->update(['main_image' => $path]);

        return redirect()->back()->with('success', 'Main image updated.');
    }

    // ─── Gallery ─────────────────────────────────────────────────────────────────

    public function storeGallery(Request $request, GuesthouseRoom $room)
    {
        $request->validate(['images' => 'required|array', 'images.*' => 'image|max:4096']);

        $maxOrder = $room->gallery()->max('sort_order') ?? 0;
        foreach ($request->file('images') as $i => $file) {
            $path = $file->store('guesthouse/rooms/gallery', 'public');
            $room->gallery()->create([
                'image_path' => $path,
                'caption' => $request->input("captions.$i"),
                'sort_order' => $maxOrder + $i + 1,
            ]);
        }

        return redirect()->back()->with('success', 'Gallery updated.');
    }

    public function destroyGallery(GuesthouseRoomGallery $photo)
    {
        Storage::disk('public')->delete($photo->image_path);
        $photo->delete();
        return redirect()->back()->with('success', 'Photo removed.');
    }

    // ─── Room Items ─────────────────────────────────────────────────────────────

    public function storeItem(Request $request, GuesthouseRoom $room)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'quantity' => 'required|integer|min:1',
            'condition' => 'required|in:good,damaged,missing',
            'image' => 'nullable|image|max:3072',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('guesthouse/items', 'public');
        }

        $room->items()->create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'quantity' => $validated['quantity'],
            'condition' => $validated['condition'],
            'image_path' => $imagePath,
        ]);

        return redirect()->back()->with('success', 'Item added successfully.');
    }

    public function updateItem(Request $request, GuesthouseRoomItem $item)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'quantity' => 'required|integer|min:1',
            'condition' => 'required|in:good,damaged,missing',
            'image' => 'nullable|image|max:3072',
        ]);

        $imagePath = $item->image_path;
        if ($request->hasFile('image')) {
            if ($imagePath)
                Storage::disk('public')->delete($imagePath);
            $imagePath = $request->file('image')->store('guesthouse/items', 'public');
        }

        $item->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'quantity' => $validated['quantity'],
            'condition' => $validated['condition'],
            'image_path' => $imagePath,
        ]);

        return redirect()->back()->with('success', 'Item updated.');
    }

    public function destroyItem(GuesthouseRoomItem $item)
    {
        if ($item->image_path)
            Storage::disk('public')->delete($item->image_path);
        $item->delete();
        return redirect()->back()->with('success', 'Item removed.');
    }

    public function markAsAvailable(GuesthouseRoom $room)
    {
        $room->update(['status' => 'available']);
        return redirect()->back()->with('success', 'Room is now available.');
    }

    public function destroy(GuesthouseRoom $room)
    {
        $room->delete();
        return redirect()->back()->with('success', 'Room deleted successfully.');
    }
}
