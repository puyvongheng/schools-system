<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class DepartmentScope implements Scope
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

        // If the user has a department_id assigned, restrict them to that department
        if ($user->department_id) {
            $table = $model->getTable();

            if ($model instanceof \App\Models\Educational\Structure\Faculty) {
                // Can only see the Faculty their Department belongs to
                $facultyId = \App\Models\Educational\Structure\Department::where('id', $user->department_id)->value('faculty_id');
                $builder->where($table . '.id', $facultyId);
            } elseif ($model instanceof \App\Models\Educational\Structure\Department) {
                // Can only see their own Department
                $builder->where($table . '.id', $user->department_id);
            } elseif ($model instanceof \App\Models\Educational\Structure\Major) {
                // Major has department_id
                $builder->where($table . '.department_id', $user->department_id);
            } elseif ($model instanceof \App\Models\Educational\Structure\MajorDegreeLevel) {
                // MajorDegreeLevel belongs to Major which belongs to Department
                $builder->whereHas('major', function ($q) use ($user) {
                    $q->where('department_id', $user->department_id);
                });
            } else {
                // Default fallback: assume the table has department_id
                $builder->where($table . '.department_id', $user->department_id);
            }
        }
    }
}
