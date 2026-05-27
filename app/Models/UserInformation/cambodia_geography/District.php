<?php

namespace App\Models\UserInformation\cambodia_geography;

use Illuminate\Database\Eloquent\Model;

class District extends Model
{
    protected $table = 'tb_district';

    protected $fillable = [
        'province_code',
        'code',
        'type',
        'khmer',
        'english',
        'commune',
        'sangkat',
        'village',
        'reference',
        'official_note',
        'note_by_checker',
    ];

    public function province()
    {
        return $this->belongsTo(Province::class, 'province_code', 'code');
    }

    public function communes()
    {
        return $this->hasMany(Commune::class, 'district_code', 'code');
    }
}
