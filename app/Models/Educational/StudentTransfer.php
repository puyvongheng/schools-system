<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentTransfer extends Model
{
    use HasFactory;

    protected $table = 'student_transfers';

    protected $fillable = [
        'student_id',
        'old_school_id',
        'new_school_id',
        'old_school_name_kh',
        'new_school_name_kh',
        'high_school_name_kh',
        'high_school_graduation_year',
        'reason',
        'status',
        'transferred_at',
    ];

    protected $casts = [
        'transferred_at' => 'datetime',
        'high_school_graduation_year' => 'integer',
    ];

    /**
     * ✅ ទំនាក់ទំនងទៅសិស្ស
     */
    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * ✅ សាលាចាស់
     */
    public function oldSchool()
    {
        return $this->belongsTo(School::class, 'old_school_id');
    }

    /**
     * ✅ សាលាថ្មី
     */
    public function newSchool()
    {
        return $this->belongsTo(School::class, 'new_school_id');
    }

    /**
     * ✅ Accessor បកស្រាយស្ថានភាពជាភាសាខ្មែរ
     */
    public function getStatusKhAttribute()
    {
        return match ($this->status) {
            'active' => 'កំពុងសិក្សា',
            'graduated' => 'បញ្ចប់សិក្សា',
            'transferred' => 'បានផ្ទេរ',
            'dropped' => 'បោះបង់',
            'suspended' => 'ព្យួរ',
            default => 'មិនស្គាល់ស្ថានភាព',
        };
    }
}
