<?php

namespace App\Models\clinic;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicInventoryBatch extends Model
{
    use HasFactory;

    protected $table = 'clinic_inventory_batches';

    protected $fillable = [
        'inventory_id',
        'batch_number',
        'supplier_name',
        'purchase_date',
        'expiry_date',
        'cost_price',
        'selling_price',
        'qty_units',
        'qty_subunits',
        'notes'
    ];

    public function inventory()
    {
        return $this->belongsTo(ClinicInventory::class, 'inventory_id');
    }

    // Helper to get total subunits
    public function getTotalSubunitsAttribute()
    {
        $factor = $this->inventory->conversion_factor ?: 1;
        return ($this->qty_units * $factor) + $this->qty_subunits;
    }
}
