<?php

namespace App\Models\lms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\User;

class LmsBorrow extends Model
{
    protected $table = 'lms_borrows';
    protected $fillable = [
        'book_copy_id', 
        'user_id', 
        'borrow_date', 
        'due_date', 
        'return_date', 
        'status'
    ];

    protected $casts = [
        'book_copy_id' => 'integer',
        'user_id' => 'integer',
        'borrow_date' => 'date',
        'due_date' => 'date',
        'return_date' => 'date',
        'status' => 'string',
    ];

    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(LmsBookCopy::class, 'book_copy_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fine(): HasOne
    {
        return $this->hasOne(LmsFine::class, 'borrow_id');
    }
}
