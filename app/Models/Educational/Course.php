<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'major_id',
        'price',
        'duration_weeks',
        'duration_text',
        'type'
    ];

    public function major()
    {
        return $this->belongsTo(Major::class);
    }


}
