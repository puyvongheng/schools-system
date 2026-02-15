<?php

namespace App\Models\Educational\Dms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Utility extends Model
{
    use HasFactory;

    protected $table = 'dms_utilities';

    protected $fillable = [
        'name',
        'rate_per_unit',
    ];
}
