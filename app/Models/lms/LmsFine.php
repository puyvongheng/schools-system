<?php

namespace App\Models\lms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsFine extends Model
{
    protected $table = 'lms_fines';
    protected $fillable = ['borrow_id', 'amount', 'is_paid'];

    public function borrow(): BelongsTo
    {
        return $this->belongsTo(LmsBorrow::class, 'borrow_id');
    }
}
