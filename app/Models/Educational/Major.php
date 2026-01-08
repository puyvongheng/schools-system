<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Model;

use App\Models\Educational\{Subject, Department, Course};



use Illuminate\Database\Eloquent\Factories\HasFactory;

class Major extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 
        'department_id',
        'duration_years'
         ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }


    public function courses()
    {
        return $this->hasMany(Course::class);
    }

    public function majorDegreeLevel()
    {
        return $this->hasOne(\App\Models\Educational\MajorDegreeLevel::class, 'major_id', 'id');
    }


    public function subjects()
    {
        return $this->hasMany(Subject::class);
    }
}
