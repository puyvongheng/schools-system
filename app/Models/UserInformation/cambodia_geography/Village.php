<?php

namespace App\Models\UserInformation\cambodia_geography;

use Illuminate\Database\Eloquent\Model;

class Village extends Model
{
    protected $table = 'tb_village';

    protected $fillable = [
        'commune_code',
        'code',
        'khmer',
        'english',
        'reference',
        'official_note',
        'note_by_checker',
    ];

    public function commune()
    {
        return $this->belongsTo(Commune::class, 'commune_code', 'code');
    }
}
