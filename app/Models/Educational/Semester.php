<?php

namespace App\Models\Educational;

use App\Models\Educational\AcademicYear;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Semester extends Model
{
    use HasFactory;
    use SoftDeletes;
    use LogsActivity;

    protected $fillable = [
        'name', 
        'academic_year_id', 
        'start_date', 
        'end_date',
        'status',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'academic_year_id', 'start_date', 'end_date', 'status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('semester')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created'  => "Semester \"{$this->name}\" was created.",
                'updated'  => "Semester \"{$this->name}\" was updated.",
                'deleted'  => "Semester \"{$this->name}\" was deleted.",
                'restored' => "Semester \"{$this->name}\" was restored.",
                default    => "Semester \"{$this->name}\" triggered {$eventName}.",
            });
    }

    protected $casts = [
        'name' => 'string',
        'academic_year_id' => 'integer',
        'start_date' => 'date',
        'end_date'   => 'date',
        'status'     => 'boolean',
    ];
    

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * Scope for advanced semester filtering and sorting.
     */
    public function scopeFilter($query, array $filters)
    {
        return $query->where(function ($q) use ($filters) {
            if (!empty($filters['search'])) {
                $search = $filters['search'];
                $q->where('name', 'like', "%{$search}%")
                  ->orWhereHas('academicYear', function ($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%");
                  });
            }
        })
        
        ->when($filters['academic_year_id'] ?? null, function ($q, $yearId) {
            $q->where('academic_year_id', $yearId);
        })

        ->when($filters['sort_field'] ?? null, function ($q, $field) use ($filters) {
            $allowedSorts = ['id', 'name', 'academic_year_id', 'start_date', 'end_date', 'created_at', 'status'];
            $order = ($filters['sort_order'] ?? 'descend') === 'ascend' ? 'asc' : 'desc';
            
            if (in_array($field, $allowedSorts)) {
                $q->orderBy($field, $order);
            } else {
                $q->orderBy('created_at', 'desc');
            }
        }, function ($q) {
            $q->orderBy('created_at', 'desc');
        });
    }
}
