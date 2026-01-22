<?php

namespace App\Models;

use App\Models\Ecommerce\Payment;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class PaymentMethod extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'icon',
        'slug',
        'description',
        'status',
        ];


    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
    // for shop 
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
