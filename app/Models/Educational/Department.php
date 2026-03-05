<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use App\Models\Educational\{Faculty, Major};
    

class Department extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 
        'faculty_id'
        ];

    protected $casts = [
        'name' => 'string',
        'faculty_id' => 'integer',
    ];

    public function faculty()
    {
        return $this->belongsTo(Faculty::class);
    }

    public function majors()
    {
        return $this->hasMany(Major::class);
    }
}
