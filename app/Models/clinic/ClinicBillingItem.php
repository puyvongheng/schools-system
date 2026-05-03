<?php

namespace App\Models\clinic;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicBillingItem extends Model
{
    use HasFactory;

    protected $table = 'clinic_billing_items';

    protected $fillable = [
        'billing_id',
        'inventory_id',
        'qty',
        'price',
        'subtotal',
    ];

    public function billing()
    {
        return $this->belongsTo(ClinicBilling::class, 'billing_id');
    }

    public function inventory()
    {
        return $this->belongsTo(ClinicInventory::class, 'inventory_id');
    }
}
