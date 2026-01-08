<?php

namespace App\Models\Educational;

use App\Models\UserInformation;
use App\Models\Educational\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;



class StudentParent extends Model
{
    use HasFactory;

    protected $table = 'student_parents';

    protected $fillable = [
        'student_id',
        'user_information_id',
        'user_id',
        'type', // ⭐ ADD THIS


    ];



    // Link to Student
    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    // Link to UserInformation of parent
    public function userInformation()
    {
        return $this->belongsTo(UserInformation::class, 'user_information_id');
    }

    // Optional link to User account
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
