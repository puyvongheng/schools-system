<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class FacultyScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        // Avoid infinite loop by checking if user is already resolved
        if (!Auth::hasUser() || app()->runningInConsole()) {
            return;
        }

        $user = Auth::user();

        // Use permission instead of role to allow viewing all data
        if ($user->can('system.users.bypass_faculty_filter')) {
            return;
        }

        // If the user has a faculty_id assigned, restrict them to that faculty
        if ($user->faculty_id) {
            $table = $model->getTable();

            if ($model instanceof \App\Models\Educational\Structure\Faculty) {
                // Can only see their own Faculty
                $builder->where($table . '.id', $user->faculty_id);
            } elseif ($model instanceof \App\Models\Educational\Structure\Department) {
                // Can only see Departments under their Faculty
                $builder->where($table . '.faculty_id', $user->faculty_id);
            } elseif ($model instanceof \App\Models\Educational\Structure\Major) {
                // Major belongs to Department which belongs to Faculty
                $builder->whereHas('department', function ($q) use ($user) {
                    $q->where('faculty_id', $user->faculty_id);
                });
            } elseif ($model instanceof \App\Models\Educational\Structure\MajorDegreeLevel) {
                // MajorDegreeLevel belongs to Major which belongs to Department which belongs to Faculty
                $builder->whereHas('major.department', function ($q) use ($user) {
                    $q->where('faculty_id', $user->faculty_id);
                });
            } elseif ($model instanceof \App\Models\Educational\Evaluation\EvaluationForm) {
                $builder->where(function ($q) use ($user) {
                    $q->whereHas('majorDegreeLevel.major.department', function ($sq) use ($user) {
                        $sq->where('faculty_id', $user->faculty_id);
                    })->orWhereHas('teachers.department', function ($sq) use ($user) {
                        $sq->where('faculty_id', $user->faculty_id);
                    });
                });
            } elseif ($model instanceof \App\Models\Educational\Evaluation\Evaluation) {
                $builder->where(function ($q) use ($user) {
                    $q->whereHas('form.majorDegreeLevel.major.department', function ($sq) use ($user) {
                        $sq->where('faculty_id', $user->faculty_id);
                    })->orWhereHas('teacher.department', function ($sq) use ($user) {
                        $sq->where('faculty_id', $user->faculty_id);
                    });
                });
            } elseif ($model instanceof \App\Models\Educational\Teacher\Teacher) {
                $builder->whereHas('department', function ($q) use ($user) {
                    $q->where('faculty_id', $user->faculty_id);
                });
            } else {
                // Default fallback: assume the table has faculty_id
                $builder->where($table . '.faculty_id', $user->faculty_id);
            }
        }
    }
}
