<?php

namespace App\Models\Educational;

use App\Models\Brand;
use App\Models\Educational\Student;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;



class School extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'brand_id',
        'address',
        'phone',
        'email',
        'is_main_branch'
    ];

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function students()
    {
        return $this->hasMany(Student::class);
    }

    public function teachers()
    {
        return $this->hasMany(Teacher::class);
    }
}
