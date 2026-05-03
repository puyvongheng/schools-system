<?php

namespace App\Models\clinic;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicInventory extends Model
{
    use HasFactory;

    protected $table = 'clinic_inventory';

    protected $fillable = [
        'medicine_name',
        'image',
        'category_id',
        'tags',
        'unit_name',
        'subunit_name',
        'conversion_factor',
        'description'
    ];

    protected $casts = [
        'tags' => 'array',
    ];

    protected $appends = ['total_stock'];

    public function category()
    {
        return $this->belongsTo(ClinicMedicineCategory::class, 'category_id');
    }

    public function batches()
    {
        return $this->hasMany(ClinicInventoryBatch::class, 'inventory_id');
    }

    // Calculate total stock across all batches
    public function getTotalStockAttribute()
    {
        $factor = (int) ($this->conversion_factor ?: 1);
        $totalSubunits = $this->batches->reduce(function ($carry, $batch) use ($factor) {
            return $carry + ($batch->qty_units * $factor) + $batch->qty_subunits;
        }, 0);

        $units = floor($totalSubunits / $factor);
        $remainder = $totalSubunits % $factor;

        return [
            'total_subunits' => $totalSubunits,
            'units' => $units,
            'remainder' => $remainder,
            'formatted' => "{$units} {$this->unit_name}" . ($remainder > 0 ? " & {$remainder} {$this->subunit_name}" : "")
        ];
    }
}
