<?php

namespace App\Models\Financial;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = [
        'category_id', 'amount', 'payment_method_id', 
        'reference', 'expense_date', 'notes', 
        'attachment', 'created_by'
    ];

    public function category()
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

}
