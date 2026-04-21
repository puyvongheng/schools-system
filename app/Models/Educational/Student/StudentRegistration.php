<?php

namespace App\Models\Educational\Student;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Educational\Structure\{Major, DegreeLevel};
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Structure\MajorDegreeLevel;

class StudentRegistration extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'student_id',
        'academic_year_id',
        'major_degree_level_id',
        'year_level',
        'total_fee',
        'discount_amount',
        'scholarship_percentage',
        'final_fee',
        'payment_term',
        'status',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'major_degree_level_id' => 'integer',
        'total_fee' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'scholarship_percentage' => 'decimal:2',
        'final_fee' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = ['balance'];

    // Relations
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(\App\Models\Educational\Calendar\AcademicYear::class);
    }

    public function majorDegreeLevel()
    {
        return $this->belongsTo(MajorDegreeLevel::class, 'major_degree_level_id');
    }

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class, 'student_registration_id');
    }

    public function payments()
    {
        return $this->hasMany(StudentPayment::class, 'student_registration_id');
    }

    /**
     * Calculate what's still owed for this annual package.
     */
    public function getBalanceAttribute()
    {
        $paid = $this->payments()->where('verify_status', 'verified')->sum('amount_paid');
        return $this->final_fee - $paid;
    }
}
