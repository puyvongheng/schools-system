<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    use HasFactory;

    // Mass assignable fields
    protected $fillable = [
        'name',
        'slug',
        'logo',
        'is_verified',
        'verified_at',
        'verified_by',
    ];

    // If you want to cast is_verified to boolean and verified_at to datetime
    protected $casts = [
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
    ];

    // Relationship: who verified this brand
    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }




    // Relationship: Brand has many schools
    public function schools()
    {
        return $this->hasMany(\App\Models\Educational\School::class);
    }

    // Relationship: Brand has many shops (assuming you have a Shop model)
    public function shops()
    {
        return $this->hasMany(\App\Models\Ecommerce\Shop::class);
    }


}
