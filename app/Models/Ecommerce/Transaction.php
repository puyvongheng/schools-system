<?php

namespace App\Models\Ecommerce;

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
