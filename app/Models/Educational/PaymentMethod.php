<?php

namespace App\Models\Educational;  // ✅ ត្រឹមត្រូវ

use App\Models\Educational\StudentPayment; // បើចង់ភ្ជាប់ទៅ StudentPayment

use App\Models\RegistrationsPayment;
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

    public function payments()
    {
        return $this->hasMany(RegistrationsPayment::class, 'payment_method_id');
    }
}
