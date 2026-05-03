<?php

namespace App\Http\Controllers\clinic;

use App\Http\Controllers\Controller;
use App\Models\clinic\ClinicInventory;
use App\Models\clinic\ClinicInventoryBatch;
use App\Models\clinic\ClinicMedicineCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InventoryController extends Controller
{
    public function index()
    {
        $inventory = ClinicInventory::with(['category', 'batches'])
            ->orderBy('medicine_name')
            ->get();

        return Inertia::render('clinic/Inventory/Index', [
            'inventory' => $inventory,
            'categories' => ClinicMedicineCategory::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'medicine_name' => 'required|string|max:150',
            'image' => 'nullable|string',
            'category_id' => 'nullable|exists:clinic_medicine_categories,id',
            'unit_name' => 'required|string|max:50',
            'subunit_name' => 'required|string|max:50',
            'conversion_factor' => 'required|integer|min:1',
            'tags' => 'nullable|array',
            'description' => 'nullable|string',
        ]);

        ClinicInventory::create($validated);
        return redirect()->back()->with('success', 'Medicine entry created.');
    }

    public function update(Request $request, ClinicInventory $inventory)
    {
        $validated = $request->validate([
            'medicine_name' => 'required|string|max:150',
            'image' => 'nullable|string',
            'category_id' => 'nullable|exists:clinic_medicine_categories,id',
            'unit_name' => 'required|string|max:50',
            'subunit_name' => 'required|string|max:50',
            'conversion_factor' => 'required|integer|min:1',
            'tags' => 'nullable|array',
            'description' => 'nullable|string',
        ]);

        $inventory->update($validated);
        return redirect()->back()->with('success', 'Medicine updated.');
    }

    public function addBatch(Request $request)
    {
        $validated = $request->validate([
            'inventory_id' => 'required|exists:clinic_inventory,id',
            'batch_number' => 'nullable|string|max:50',
            'supplier_name' => 'nullable|string|max:150',
            'purchase_date' => 'nullable|date',
            'expiry_date' => 'nullable|date',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'qty_units' => 'required|integer|min:0',
            'qty_subunits' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
        ]);

        ClinicInventoryBatch::create($validated);
        return redirect()->back()->with('success', 'Stock batch added successfully.');
    }

    public function storeCategory(Request $request)
    {
        $request->validate(['name' => 'required|string|max:100|unique:clinic_medicine_categories,name']);
        ClinicMedicineCategory::create(['name' => $request->name]);
        return redirect()->back()->with('success', 'Category created.');
    }

    public function destroy(ClinicInventory $inventory)
    {
        $inventory->delete();
        return redirect()->back()->with('success', 'Medicine removed.');
    }
}
