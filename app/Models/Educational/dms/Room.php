<?php

namespace App\Models\Educational\Dms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    use HasFactory;

    protected $table = 'dms_rooms';

    protected $fillable = [
        'dormitory_id',
        'room_number',
        'capacity',
    ];

    public function dormitory()
    {
        return $this->belongsTo(Dormitory::class, 'dormitory_id');
    }

    public function beds()
    {
        return $this->hasMany(Bed::class, 'room_id');
    }

    public function billingRecords()
    {
        return $this->hasMany(BillingRecord::class, 'room_id');
    }
}
