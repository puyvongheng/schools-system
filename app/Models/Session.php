<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Session extends Model
{
    protected $table = 'sessions';

    protected $primaryKey = 'id';

    public $incrementing = false; // because id is string

    protected $keyType = 'string';

    public $timestamps = false; // session table doesn’t use created_at/updated_at

    protected $fillable = [
        'id',
        'user_id',
        'ip_address',
        'user_agent',
        'payload',
        'last_activity',
    ];

    // Relation with user
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
