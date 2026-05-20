<?php

namespace App\Models\Educational\Scholarship;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Structure\MajorDegreeLevel;

class StudentScholarship extends Model
{
    use HasFactory;

    protected $table = 'scholarship_students';

    protected $fillable = [
        'student_id',
        'scholarship_id',
        'major_degree_level_id',
        'claim_document_url',
        'status',
        'verified_by',
        'verified_at',
        'remark',
    ];

    protected $casts = [
        'student_id' => 'integer',
        'scholarship_id' => 'integer',
        'major_degree_level_id' => 'integer',
        'verified_by' => 'integer',
        'verified_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function scholarship()
    {
        return $this->belongsTo(Scholarship::class);
    }

    public function majorDegreeLevel()
    {
        return $this->belongsTo(MajorDegreeLevel::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
