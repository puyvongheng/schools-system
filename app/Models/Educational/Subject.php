<?php

namespace App\Models\Educational;

use App\Models\Educational\Major;
use App\Models\Educational\Teacher\Teacher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'major_id',
        'credit',
    ];

    protected $casts = [
        'code' => 'string',
        'name' => 'string',
        'major_id' => 'integer',
        'credit' => 'integer',
    ];

    public function major()
    {
        return $this->belongsTo(Major::class);
    }

    public function teachers()
    {
        return $this->belongsToMany(Teacher::class, 'subject_teacher');
    }
}
