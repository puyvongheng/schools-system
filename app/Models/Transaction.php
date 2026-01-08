<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'payment_method_id',   // NEW

        'amount',
        'type',
        'status',
        'notes',
        'source',        // ADD
        'reference',     // ADD
        'hash',          // ADD

    ];


    /**
     * 🧍‍♂️ អ្នកធ្វើប្រតិបត្តិការ (Buyer/Seller)
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }
}

// ALTER TABLE `transactions`
// ADD COLUMN `source` ENUM('topup','transfer','payment','refund','system') NOT NULL DEFAULT 'system'
// AFTER `type`;

// ALTER TABLE `transactions`
// ADD COLUMN `reference` VARCHAR(255) NULL AFTER `status`;

// ALTER TABLE `transactions`
// ADD COLUMN `hash` VARCHAR(255) NULL AFTER `reference`;
