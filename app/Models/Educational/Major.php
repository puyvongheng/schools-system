<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Model;

use App\Models\Educational\{Subject, Department, MajorDegreeLevel};



use Illuminate\Database\Eloquent\Factories\HasFactory;

class Major extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 
        'department_id',
        'duration_years'
    ];

    protected $casts = [
        'name' => 'string',
        'department_id' => 'integer',
        'duration_years' => 'integer',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }


    public function majorDegreeLevel()
    {
        return $this->hasOne(MajorDegreeLevel::class, 'major_id', 'id');
    }


    public function subjects()
    {
        return $this->hasMany(Subject::class);
    }
}
