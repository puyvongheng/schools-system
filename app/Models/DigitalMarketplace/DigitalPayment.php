<?php

namespace App\Models\DigitalMarketplace;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DigitalPayment extends Model
{
    use HasFactory;

    protected $table = 'digital_marketplace_payments';

    protected $fillable = [
        'order_id',
        'method',
        'transaction_id',
        'amount',
        'status',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(DigitalOrder::class, 'order_id');
    }
}
