<?php

namespace App\Models\Educational\Student;

use Illuminate\Database\Eloquent\Model;

class StudentDocument extends Model
{
    protected $table = 'student_documents';

    protected $fillable = [
        'student_id',
        'identity_card_no',
        'identity_card_photo',
        'high_school_diploma_image',
    ];

    protected $casts = [
        'student_id' => 'integer',
        'identity_card_no' => 'string',
        'identity_card_photo' => 'string',
        'high_school_diploma_image' => 'string',
    ];

    /**
     * One-to-One (belongs to Student)
     */
    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
