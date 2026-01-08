<?php

namespace App\Models\Ecommerce;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Currency extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'exchange_rate',
        'status',
    ];

    /**
     * Optional: Relation to stocks
     */
    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    /**
     * Optional: Scope for active currencies
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
