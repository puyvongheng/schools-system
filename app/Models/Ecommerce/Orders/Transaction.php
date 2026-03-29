<?php

namespace App\Models\Ecommerce\Orders;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_id',
        'user_id',
        'amount',
        'type',   // credit or debit
        'status', // pending, completed, failed, refunded, cancelled
        'notes',
    ];

    protected $casts = [
        'payment_id' => 'integer',
        'user_id' => 'integer',
        'amount' => 'decimal:2',
        'type' => 'string',
        'status' => 'string',
        'notes' => 'string',
    ];

    /**
     * The payment associated with this transaction
     */
    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * The user who performed the transaction
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }



}
