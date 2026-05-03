<?php

namespace App\Http\Controllers\clinic;

use App\Http\Controllers\Controller;
use App\Models\clinic\ClinicBilling;
use App\Models\clinic\ClinicBillingItem;
use App\Models\clinic\ClinicInventory;
use App\Models\clinic\ClinicInventoryBatch;
use App\Models\clinic\ClinicPatient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ClinicPOSController extends Controller
{
    public function index()
    {
        $inventory = ClinicInventory::with(['category', 'batches'])
            ->orderBy('medicine_name')
            ->get()
            ->map(function ($item) {
                return $item;
            })
            ->filter(function ($item) {
                return $item->total_stock['total_subunits'] > 0;
            })
            ->values();

        return Inertia::render('clinic/POS/Index', [
            'patients' => ClinicPatient::orderBy('full_name')->get(['id', 'full_name', 'phone']),
            'inventory' => $inventory,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'patient_id' => 'nullable|exists:clinic_patients,id',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:clinic_inventory,id',
            'items.*.is_subunit' => 'required|boolean',
            'items.*.qty' => 'required|integer|min:1',
            'payment_method' => 'required|in:cash,aba,wing,card',
        ]);

        return DB::transaction(function () use ($request) {
            $totalMedicineFee = 0;
            $billingItemsData = [];

            foreach ($request->items as $item) {
                $product = ClinicInventory::findOrFail($item['id']);
                $factor = (int) ($product->conversion_factor ?: 1);

                // Total subunits to deduct for this line item
                $subunitsToDeduct = $item['is_subunit'] ? $item['qty'] : ($item['qty'] * $factor);

                // Calculate Price
                // We use the price from the latest batch or a specific batch? 
                // Usually FIFO deduction but one price displayed in POS.
                // Let's use the first available batch's price or the master price.
                $firstBatch = $product->batches()->where(function ($q) use ($factor) {
                    $q->where('qty_units', '>', 0)->orWhere('qty_subunits', '>', 0);
                })->first();

                if (!$firstBatch)
                    throw new \Exception("No active batches for {$product->medicine_name}");

                $unitPrice = $item['is_subunit'] ? ($firstBatch->selling_price / $factor) : $firstBatch->selling_price;
                $lineSubtotal = $unitPrice * $item['qty'];
                $totalMedicineFee += $lineSubtotal;

                $billingItemsData[] = [
                    'inventory_id' => $product->id,
                    'qty' => $item['qty'],
                    'price' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                    'is_subunit' => $item['is_subunit']
                ];

                // Deduct from batches (FIFO)
                $remainingToDeduct = $subunitsToDeduct;
                $activeBatches = $product->batches()
                    ->where(function ($q) {
                        $q->where('qty_units', '>', 0)->orWhere('qty_subunits', '>', 0);
                    })
                    ->orderBy('purchase_date', 'asc')
                    ->get();

                foreach ($activeBatches as $batch) {
                    if ($remainingToDeduct <= 0)
                        break;

                    $batchSubunits = ($batch->qty_units * $factor) + $batch->qty_subunits;

                    if ($batchSubunits <= $remainingToDeduct) {
                        $remainingToDeduct -= $batchSubunits;
                        $batch->update(['qty_units' => 0, 'qty_subunits' => 0]);
                    } else {
                        $newTotalSubunits = $batchSubunits - $remainingToDeduct;
                        $batch->update([
                            'qty_units' => floor($newTotalSubunits / $factor),
                            'qty_subunits' => $newTotalSubunits % $factor
                        ]);
                        $remainingToDeduct = 0;
                    }
                }

                if ($remainingToDeduct > 0) {
                    throw new \Exception("Insufficient stock for {$product->medicine_name} across all batches.");
                }
            }

            $billing = ClinicBilling::create([
                'patient_id' => $request->patient_id,
                'medicine_fee' => $totalMedicineFee,
                'total' => $totalMedicineFee,
                'payment_method' => $request->payment_method,
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            foreach ($billingItemsData as $bData) {
                ClinicBillingItem::create(array_merge($bData, ['billing_id' => $billing->id]));
            }

            return redirect()->back()->with('success', 'Transaction completed successfully.');
        });
    }

    public function history()
    {
        return Inertia::render('clinic/POS/History', [
            'history' => ClinicBilling::with(['patient', 'items.inventory'])
                ->whereNull('consultation_id')
                ->orderBy('created_at', 'desc')
                ->paginate(20),
        ]);
    }
}
