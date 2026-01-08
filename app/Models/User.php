<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Models\Ecommerce\Shop;
use App\Models\Educational\Student;
use App\Models\Educational\Teacher;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{


    use HasApiTokens, HasRoles, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *Column ដែលមិនចង់ឲ្យបង្ហាញពេល JSON response
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }



    // Relationships  user 1 have user_information 1
    public function userInformation()
    {
        return $this->hasOne(UserInformation::class, 'user_id', 'id');
    }




    // 👨‍🏫 User → Teacher (តាមរយៈតារាង UserInformation)
    public function teacher()
    {
        return $this->hasOneThrough(
            Teacher::class,            // 👉 តារាងគោល (គោលដៅ) — ម៉ូឌែលគ្រូ
            UserInformation::class,    // 👉 តារាងកណ្តាល (តភ្ជាប់) — ព័ត៌មានអ្នកប្រើ
            'user_id',                 // 👉 ឈ្មោះសុីមាភ្ជាប់នៅលើតារាង user_information ដែលភ្ជាប់ទៅ users.id
            'user_information_id',     // 👉 ឈ្មោះសុីមាភ្ជាប់នៅលើតារាង teachers ដែលភ្ជាប់ទៅ user_information.id
            'id',                      // 👉 សោសំខាន់នៅលើតារាង users
            'id'                       // 👉 សោសំខាន់នៅលើតារាង user_information
        );
    }

    //     select * from `teachers`
    // inner join `user_information`
    // on `user_information`.`id` = `teachers`.`user_information_id`
    // where `user_information`.`user_id` = 1
    // limit 1;


    public function teachers()
    {
        return $this->hasManyThrough(
            Teacher::class,
            UserInformation::class,
            'user_id',               // FK នៅលើ user_information
            'user_information_id',   // FK នៅលើ teachers
            'id',                    // local key នៅលើ users
            'id'                     // local key នៅលើ user_information
        );
    }

    // 👨‍🎓 User → Student (via UserInformation)
    public function student()
    {
        return $this->hasOneThrough(
            Student::class,
            UserInformation::class,
            'user_id',
            'user_information_id',
            'id',
            'id'
        );
    }


    /**
     * 🏪 Shops ដែល user ជាម្ចាស់ (owner)
     */
    public function shop()
    {
        return $this->hasOne(\App\Models\Ecommerce\Shop::class, 'user_id');
    }
    public function shops()
    {
        return $this->hasMany(\App\Models\Ecommerce\Shop::class, 'user_id');
    }



    /**
     * 👨‍💼 Shops ដែល user ជាបុគ្គលិក (employee)
     */
    public function employeeShops()
    {
        return $this->hasMany(\App\Models\Ecommerce\Employee::class, 'user_id');
    }



    public function studentParents()
    {
        return $this->hasMany(StudentParent::class, 'user_id', 'id');
    }

    public function defaultShippingAddress()
    {
        return $this->hasOne(\App\Models\Ecommerce\ShippingAddress::class)
            ->where('is_default', true);
    }
}
