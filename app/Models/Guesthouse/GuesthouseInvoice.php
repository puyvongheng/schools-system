<?php

namespace App\Models\Guesthouse;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GuesthouseInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'total_hours',
        'total_days',
        'total_amount',
    ];

    public function booking()
    {
        return $this->belongsTo(GuesthouseBooking::class, 'booking_id');
    }
}
