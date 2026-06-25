<?php

namespace App\Http\Traits;

use Illuminate\Support\Facades\Auth;

trait CheckPermission
{
    /**
     * Check if the logged-in user has the given permission(s)
     *
     * @param  string|array  $permissions  Single permission or array of permissions
     * @param  bool  $requireAll  If true, require all permissions; if false, require at least one
     * @return void
     */
    public function checkPermission(string|array $permissions, bool $requireAll = false)
    {
        $user = Auth::user();

        if (! $user) {
            abort(403, 'Unauthorized'); // user not logged in
        }

        if (is_string($permissions)) {
            $permissions = [$permissions];
        }

        if ($requireAll) {
            // Require all permissions
            foreach ($permissions as $permission) {
                if (! $user->hasPermissionTo($permission)) {
                    abort(403, 'Forbidden');
                }
            }
        } else {
            // Require at least one permission
            $hasAny = false;
            foreach ($permissions as $permission) {
                if ($user->hasPermissionTo($permission)) {
                    $hasAny = true;
                    break;
                }
            }
            if (! $hasAny) {
                abort(403, 'Forbidden');
            }
        }
    }
}
