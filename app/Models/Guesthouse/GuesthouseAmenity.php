<?php

namespace App\Models\Guesthouse;

use Illuminate\Database\Eloquent\Model;

class GuesthouseAmenity extends Model
{
    protected $table = 'guesthouse_amenities';

    protected $fillable = ['name', 'name_kh', 'icon', 'color', 'sort_order'];
}
