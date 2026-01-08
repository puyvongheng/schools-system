<?php

namespace App\Models\Ecommerce;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_information_id',
         'user_id', 
         'position',
          'shop_id',
           'branch_id', 
           'status',
        'invite_status',
        'invite_token',


        ];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }


    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * 🔸 Helper: ពិនិត្យថាជា owner ឬអត់
     */
    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    /**
     * 🔸 Helper: ពិនិត្យថាជា manager ឬអត់
     */
    public function isManager(): bool
    {
        return in_array($this->role, ['owner', 'manager']);
    }

    /**
     * 🔸 Accessor: បង្ហាញ role ជាភាសាខ្មែរ
     */
    public function getRoleLabelAttribute()
    {
        return match ($this->role) {
            'owner' => 'ម្ចាស់ហាង',
            'manager' => 'អ្នកគ្រប់គ្រង',
            'editor' => 'អ្នកកែសម្រួល',
            'staff' => 'បុគ្គលិកធម្មតា',
            default => 'មិនស្គាល់',
        };
    }

    /**
     * 🔸 Accessor: បង្ហាញ status ជាភាសាខ្មែរ
     */
    public function getStatusLabelAttribute()
    {
        return $this->status === 'active' ? 'សកម្ម' : 'អសកម្ម';
    }
}
