<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

trait HasFacultyFilters
{
    /**
     * Set default faculty filter if not provided
     */
    protected function setDefaultFacultyFilter(Request $request): Request
    {
        // If faculty_id is already set in the request, do nothing
        if ($request->has('faculty_id')) {
            return $request;
        }

        // Get the authenticated user
        $user = Auth::user();

        // If user is not authenticated or doesn't have a faculty_id, return the request as is
        if (! $user || ! $user->faculty_id) {
            return $request;
        }

        // Merge the faculty_id into the request
        $request->merge([
            'faculty_id' => $user->faculty_id,
        ]);

        return $request;
    }
}
