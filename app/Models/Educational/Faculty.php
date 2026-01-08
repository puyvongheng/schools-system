<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use App\Models\Educational\{Department};


class Faculty extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
         'education_level_id',
          'school_id'
        ];

    public function departments()
    {
        return $this->hasMany(Department::class);
    }
}
