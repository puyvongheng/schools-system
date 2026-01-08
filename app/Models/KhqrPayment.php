<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KhqrPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'user_id',
        'amount',
        'qr_string',
        'md5_signature',
        'status',
        'expires_at',
        'used',
        'bank_reference',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used' => 'boolean'
    ];

    //--------------------------
    // Relationships
    //--------------------------

    // Link to Order (nullable)
    // public function order()
    // {
    //     return $this->belongsTo(Order::class);
    // }

    // Link to User (payer)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    //--------------------------
    // Helpers
    //--------------------------

    public function isExpired()
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function isActive()
    {
        return $this->status === 'pending' && !$this->isExpired();
    }

    public function markUsed()
    {
        $this->update([
            'status' => 'success',
            'used' => true
        ]);
    }
}
