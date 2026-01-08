<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RolePermissionMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure $next
     * @param string ...$permissions
     * @return mixed
     */
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::guard()->user();
        if (!$user) {
            abort(403, 'Unauthorized'); // user not logged in
        }

        

        // If no permissions required, allow access
        if (empty($permissions)) {
            return $next($request);
        }

        // Check if user has at least one of the permissions
        foreach ($permissions as $permission) {
            if ($user->hasPermissionTo($permission)) {
                return $next($request);
            }
        }

        abort(403, 'Forbidden'); // logged in but lacks permission
    }
}
