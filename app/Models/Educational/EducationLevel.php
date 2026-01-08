<?php

namespace App\Models\Educational;

use App\Models\Educational\Course;
use App\Models\Educational\Faculty;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;



class EducationLevel extends Model
{
    use HasFactory;

    protected $table = 'education_levels';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'code',
        'description',
        'school_id',
    ];

    /**
     * Relationships
     */

    // One EducationLevel can have many Faculties
    public function faculties()
    {
        return $this->hasMany(Faculty::class);
    }

    // Optional: One EducationLevel can have many courses through faculties
    public function courses()
    {
        return $this->hasManyThrough(Course::class, Faculty::class);
    }
}
