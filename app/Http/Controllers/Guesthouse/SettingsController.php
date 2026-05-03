<?php

namespace App\Http\Controllers\Guesthouse;

use App\Http\Controllers\Controller;
use App\Models\Guesthouse\GuesthouseAmenity;
use App\Models\Guesthouse\GuesthouseItemTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class SettingsController extends Controller
{
    public function index()
    {
        return Inertia::render('Guesthouse/Settings', [
            'amenities' => GuesthouseAmenity::orderBy('sort_order')->orderBy('name')->get(),
            'itemTemplates' => GuesthouseItemTemplate::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    // ─── Amenities ───────────────────────────────────────────────────────────────

    public function storeAmenity(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'name_kh' => 'nullable|string|max:100',
            'icon' => 'nullable|string|max:10',
            'color' => 'nullable|string|max:30',
            'sort_order' => 'nullable|integer',
        ]);
        GuesthouseAmenity::create($validated);
        return redirect()->back()->with('success', 'Amenity added.');
    }

    public function updateAmenity(Request $request, GuesthouseAmenity $amenity)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'name_kh' => 'nullable|string|max:100',
            'icon' => 'nullable|string|max:10',
            'color' => 'nullable|string|max:30',
            'sort_order' => 'nullable|integer',
        ]);
        $amenity->update($validated);
        return redirect()->back()->with('success', 'Amenity updated.');
    }

    public function destroyAmenity(GuesthouseAmenity $amenity)
    {
        $amenity->delete();
        return redirect()->back()->with('success', 'Amenity deleted.');
    }

    // ─── Item Templates ──────────────────────────────────────────────────────────

    public function storeItem(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'name_kh' => 'nullable|string|max:150',
            'description' => 'nullable|string',
            'default_condition' => 'required|in:good,damaged,missing',
            'sort_order' => 'nullable|integer',
            'image' => 'nullable|image|max:3072',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('guesthouse/item-templates', 'public');
        }

        GuesthouseItemTemplate::create([
            ...$validated,
            'image_path' => $imagePath,
        ]);

        return redirect()->back()->with('success', 'Item template added.');
    }

    public function updateItem(Request $request, GuesthouseItemTemplate $template)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'name_kh' => 'nullable|string|max:150',
            'description' => 'nullable|string',
            'default_condition' => 'required|in:good,damaged,missing',
            'sort_order' => 'nullable|integer',
            'image' => 'nullable|image|max:3072',
        ]);

        $imagePath = $template->image_path;
        if ($request->hasFile('image')) {
            if ($imagePath)
                Storage::disk('public')->delete($imagePath);
            $imagePath = $request->file('image')->store('guesthouse/item-templates', 'public');
        }

        $template->update([...$validated, 'image_path' => $imagePath]);
        return redirect()->back()->with('success', 'Item template updated.');
    }

    public function destroyItem(GuesthouseItemTemplate $template)
    {
        if ($template->image_path)
            Storage::disk('public')->delete($template->image_path);
        $template->delete();
        return redirect()->back()->with('success', 'Item template deleted.');
    }
}
