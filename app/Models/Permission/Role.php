<?php

namespace App\Models\Permission;

use Spatie\Permission\Models\Role as SpatieRole;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Role extends SpatieRole
{
    use LogsActivity;

    protected $guard_name = 'web';

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'guard_name', 'default_route'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('role')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created'  => "Role \"{$this->name}\" was created.",
                'updated'  => "Role \"{$this->name}\" was updated.",
                'deleted'  => "Role \"{$this->name}\" was deleted.",
                default    => "Role \"{$this->name}\" triggered {$eventName}.",
            });
    }
}
