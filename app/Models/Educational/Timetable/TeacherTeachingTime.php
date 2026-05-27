<?php
namespace App\Models\Educational\Timetable;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Timetable\{TimeSlot};
use App\Models\Educational\Teacher\Teacher;

class TeacherTeachingTime extends Model
{
    protected $table = 'timetables_teacher_teaching_time';
    protected $fillable = [
        'teacher_id',
        'time_slot_id',
        'note',
    ];
    protected $casts = [
        'teacher_id' => 'integer',
        'time_slot_id' => 'integer',
        'note' => 'string',
    ];
    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
    public function timeSlot()
    {
        return $this->belongsTo(TimeSlot::class, 'time_slot_id');
    }
}
