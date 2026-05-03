<?php

namespace App\Http\Controllers\CafesPOS;

use App\Http\Controllers\Controller;
use App\Models\CafesPOS\CafeTable;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TableController extends Controller
{
    public function index()
    {
        return Inertia::render('CafesPOS/Tables/Index', [
            'tables' => CafeTable::orderBy('table_number')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'table_number' => 'required|string|max:20',
            'capacity' => 'nullable|integer|min:1',
            'status' => 'in:available,occupied,reserved',
        ]);

        CafeTable::create($validated);

        return redirect()->back()->with('success', 'Table created successfully.');
    }

    public function update(Request $request, CafeTable $table)
    {
        $validated = $request->validate([
            'table_number' => 'required|string|max:20',
            'capacity' => 'nullable|integer|min:1',
            'status' => 'required|in:available,occupied,reserved',
        ]);

        $table->update($validated);

        return redirect()->back()->with('success', 'Table updated successfully.');
    }

    public function destroy(CafeTable $table)
    {
        $table->delete();

        return redirect()->back()->with('success', 'Table deleted successfully.');
    }

    public function toggleStatus(CafeTable $table)
    {
        $table->update([
            'status' => $table->status === 'available' ? 'occupied' : 'available',
        ]);

        return redirect()->back()->with('success', 'Table status updated.');
    }
}
