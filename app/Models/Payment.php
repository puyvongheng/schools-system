<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'amount',
        'status',
        'notes',
        'order_id',
        'payment_method_id',
    ];

 
    /**
     * 💳 វិធីបង់ប្រាក់
     */
    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    /**
     * 🔁 ប្រតិបត្តិការ (Transaction) ទាំងអស់
     */
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
