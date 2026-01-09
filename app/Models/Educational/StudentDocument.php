<?php

namespace App\Models\Educational;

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

    /**
     * One-to-One (belongs to Student)
     */
    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
