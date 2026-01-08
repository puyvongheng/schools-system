<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RegistrationsPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'registration_id',
        'amount',
        'method',
        'status',
        'paid_at'
    ];

    public function registration()
    {
        return $this->belongsTo(ClassRegistration::class, 'registration_id');
    }

  
}
