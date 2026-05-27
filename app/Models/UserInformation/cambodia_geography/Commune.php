<?php

namespace App\Models\UserInformation\cambodia_geography;

use Illuminate\Database\Eloquent\Model;

class Commune extends Model
{
    protected $table = 'tb_commune';

    protected $fillable = [
        'district_code',
        'code',
        'type',
        'khmer',
        'english',
        'village',
        'reference',
        'official_note',
        'note_by_checker',
    ];

    public function district()
    {
        return $this->belongsTo(District::class, 'district_code', 'code');
    }

    public function villages()
    {
        return $this->hasMany(Village::class, 'commune_code', 'code');
    }
}
