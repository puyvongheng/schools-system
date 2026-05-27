<?php

namespace App\Models\UserInformation\cambodia_geography;

use Illuminate\Database\Eloquent\Model;

class Province extends Model
{
    protected $table = 'tb_province';

    protected $fillable = [
        'code',
        'khmer',
        'english',
        'krong',
        'srok',
        'khan',
        'commune',
        'sangkat',
        'village',
        'reference',
        'latitude',
        'longitudes',
        'abbreviation',
        'east_en',
        'east_kh',
        'west_en',
        'west_kh',
        'south_en',
        'south_kh',
        'north_en',
        'north_kh',
    ];

    public function districts()
    {
        return $this->hasMany(District::class, 'province_code', 'code');
    }
}
