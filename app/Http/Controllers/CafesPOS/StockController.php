<?php

namespace App\Http\Controllers\CafesPOS;

use App\Http\Controllers\Controller;
use App\Models\CafesPOS\CafeProduct;
use App\Models\CafesPOS\CafeProductBatch;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StockController extends Controller
{
    public function index()
    {
        return Inertia::render('CafesPOS/Stock/Index', [
            'products' => CafeProduct::with(['batches'])->orderBy('name')->get(),
        ]);
    }

    /** Add a new inventory batch */
    public function storeBatch(Request $request, CafeProduct $product)
    {
        $validated = $request->validate([
            'supplier_name' => 'nullable|string',
            'purchase_date' => 'nullable|date',
            'expiry_date' => 'nullable|date',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'qty_units' => 'required|integer|min:0',
            'qty_subunits' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
        ]);

        $product->batches()->create($validated);

        return redirect()->back()->with('success', 'Stock batch added.');
    }

    /** Record usage/ingredients will be handled in Order flow or Manual adjustment */
    public function adjustBatch(Request $request, CafeProductBatch $batch)
    {
        $validated = $request->validate([
            'qty_units' => 'required|integer',
            'qty_subunits' => 'required|integer',
        ]);

        $batch->update([
            'qty_units' => max(0, $batch->qty_units + $validated['qty_units']),
            'qty_subunits' => max(0, $batch->qty_subunits + $validated['qty_subunits']),
        ]);

        return redirect()->back()->with('success', 'Batch adjusted.');
    }
}
