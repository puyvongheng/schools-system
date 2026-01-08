<?php

namespace App\Models\CV;

use App\Models\UserInformation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Folder extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'parent_id', // optional parent folder
        'name',
        'is_public',
    ];

    protected $casts = [
        'is_public' => 'boolean',
    ];

    // A folder belongs to a user
    public function user()
    {
        return $this->belongsTo(UserInformation::class);
    }

    // A folder can have many child folders
    public function children()
    {
        return $this->hasMany(Folder::class, 'parent_id');
    }

    // A folder may have a parent folder
    public function parent()
    {
        return $this->belongsTo(Folder::class, 'parent_id');
    }

    // A folder can have many projects
    public function projects()
    {
        return $this->hasMany(WorkExperienceProject::class);
    }

    // Optional: recursive relationship to get all descendants
    public function allChildren()
    {
        return $this->children()->with('allChildren');
    }
}
