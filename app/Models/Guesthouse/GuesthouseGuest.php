<?php

namespace App\Models\Guesthouse;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GuesthouseGuest extends Model
{
    use HasFactory;

    protected $fillable = [
        'full_name',
        'phone',
        'id_card',
        'nationality',
    ];

    public function bookings()
    {
        return $this->hasMany(GuesthouseBooking::class, 'guest_id');
    }
}
