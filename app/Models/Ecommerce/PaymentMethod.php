<?php

namespace App\Models\Ecommerce;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PaymentMethod extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'icon',
        'slug',
        'description',
        'status',
    ];

    /**
     * Payments associated with this method
     */
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
