<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentScholarship extends Model
{
    use HasFactory;

    protected $table = 'student_scholarships';

    protected $fillable = [
        'student_id',
        'school_id',
        'type',
        'duration_years',
        'academic_year',
        'granted_date',
        'expired_date',
        'description',
        'is_active',
    ];

    protected $casts = [
        'granted_date' => 'date',
        'expired_date' => 'date',
        'is_active' => 'boolean',
    ];

    /**
     * ✅ ទំនាក់ទំនងទៅសិស្ស
     */
    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * ✅ ទំនាក់ទំនងទៅសាលា
     */
    public function school()
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    /**
     * ✅ Accessor: បកស្រាយប្រភេទអាហារូបករណ៍ជាភាសាខ្មែរ
     */
    public function getTypeKhAttribute()
    {
        return match ($this->type) {
            'none' => 'គ្មានអាហារូបករណ៍',
            'partial' => 'អាហារូបករណ៍ខ្លះ',
            'full' => 'អាហារូបករណ៍ពេញ',
            default => 'មិនស្គាល់ប្រភេទ',
        };
    }
}
