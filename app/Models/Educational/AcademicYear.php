<?php

namespace App\Models\Educational;

use App\Models\Educational\Semester;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use App\Models\Educational\EducationLevel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;



class AcademicYear extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'start_date',
        'generations', // ✅ ត្រូវតែមានឈ្មោះនេះ

        'end_date',
        'education_level_id', // Make sure this is fillable
        'school_id',
    ];

    protected $casts = [
        'start_date' => 'date', // Optional: casts date automatically
        'end_date' => 'date',
    ];

    // ✅ Add this static method
    public static function currentYear()
    {
        // Example logic: return the year where start_date <= today <= end_date
        return self::where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->first();
    }
    

    // ✅ ADD THIS FUNCTION
    public function educationLevel():BelongsTo
    {
        return $this->belongsTo(EducationLevel::class, 'education_level_id');
    }

    public function semesters()
    {
        return $this->hasMany(Semester::class);
    }






    /* ---------------------------------
       CACHE INVALIDATION លុប Cache ស្វ័យប្រវត្តិ (សំខាន់ណាស់)
    ---------------------------------- */

    protected static function booted()
    {
        static::saved(function ($academicYear) {
            self::clearCache($academicYear->id);
        });
        static::deleted(function ($academicYear) {
            self::clearCache($academicYear->id);
        });
    }

    public static function clearCache(int $id): void
    {
        Cache::forget("academic_year_{$id}");
    }
}
