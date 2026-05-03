<?php

namespace App\Models\Guesthouse;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GuesthouseUtility extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'prev_electricity_unit',
        'curr_electricity_unit',
        'electricity_rate',
        'prev_water_unit',
        'curr_water_unit',
        'water_rate',
        'fixed_service_fee',
        'billing_month',
        'total_amount',
        'status',
    ];

    public function booking()
    {
        return $this->belongsTo(GuesthouseBooking::class, 'booking_id');
    }
}
