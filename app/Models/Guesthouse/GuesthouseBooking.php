<?php

namespace App\Models\Guesthouse;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GuesthouseBooking extends Model
{
    use HasFactory;

    protected $fillable = [
        'guest_id',
        'room_id',
        'check_in',
        'check_out',
        'booking_type',
        'status',
        'deposit_amount',
        'expected_duration',
    ];

    protected $casts = [
        'check_in' => 'datetime',
        'check_out' => 'datetime',
    ];

    public function guest()
    {
        return $this->belongsTo(GuesthouseGuest::class, 'guest_id');
    }

    public function room()
    {
        return $this->belongsTo(GuesthouseRoom::class, 'room_id');
    }

    public function payments()
    {
        return $this->hasMany(GuesthousePayment::class, 'booking_id');
    }

    public function invoice()
    {
        return $this->hasOne(GuesthouseInvoice::class, 'booking_id');
    }

    public function utilities()
    {
        return $this->hasMany(GuesthouseUtility::class, 'booking_id');
    }
}
