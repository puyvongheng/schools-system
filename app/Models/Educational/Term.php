<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Term extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'semester_id', 'start_date', 'end_date'];

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }
}
