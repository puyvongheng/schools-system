<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    use HasFactory;
    protected $fillable = [
        'name',
        'address_line1',
        'address_line2',
        'village',
        'commune',
        'district',
        'province',




        'city',
        'state',
        'postal_code',
        'country',
        'is_default',
    ];

    public function systemSetting()
    {
        return $this->belongsTo(SystemSetting::class);
    }
}
