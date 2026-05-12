<?php

namespace App\Models\Educational\dms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BillingRecord extends Model
{
    use HasFactory;

    protected $table = 'dms_billing_records';

    protected $fillable = [
        'room_id',
        'total_amount',
        'generated_at',
    ];

    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id');
    }
}
