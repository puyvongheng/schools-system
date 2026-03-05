<?php

namespace App\Models\Ecommerce;

use App\Models\User;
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
    
    protected $casts = [
        'user_information_id' => 'integer',
        'user_id' => 'integer',
        'position' => 'string',
        'shop_id' => 'integer',
        'branch_id' => 'integer',
        'status' => 'string',
        'invite_status' => 'string',
        'invite_token' => 'string',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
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

 
    public function getStatusLabelAttribute()
    {
        return $this->status === 'active' ? 'សកម្ម' : 'អសកម្ម';
    }
}
