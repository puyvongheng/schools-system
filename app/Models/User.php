<?php
namespace App\Models;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Teacher\Teacher;
use App\Models\UserInformation\{UserInformation, TelegramUser};

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use NotificationChannels\WebPush\HasPushSubscriptions;

class User extends Authenticatable implements MustVerifyEmail
{

    use HasApiTokens, HasRoles, HasFactory, Notifiable, LogsActivity, HasPushSubscriptions;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('user_management')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created'  => "user_created|{\"name\":\"{$this->name}\"}",
                'updated'  => "user_updated|{\"name\":\"{$this->name}\"}",
                'deleted'  => "user_deleted|{\"name\":\"{$this->name}\"}",
                default    => "user_triggered|{\"event\":\"{$eventName}\",\"name\":\"{$this->name}\"}",
            });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'two_factor_enabled',
        'two_factor_code',
        'two_factor_expires_at',
        'notify_telegram',
        'notify_email',
        'notify_system',
        'notify_login_email',
        'notify_login_telegram',
        'notify_login_system',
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
            'two_factor_enabled' => 'boolean',
            'notify_telegram' => 'boolean',
            'notify_email' => 'boolean',
            'notify_system' => 'boolean',
            'notify_login_email' => 'boolean',
            'notify_login_telegram' => 'boolean',
            'notify_login_system' => 'boolean',
        ];
    }



    // Relationships  user 1 have user_information 1
    public function userInformation()
    {
        return $this->hasOne(UserInformation::class, 'user_id', 'id');
    }




    public function telegramUser()
    {
        return $this->hasOne(TelegramUser::class);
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
     * Send the password reset notification.
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * Send the email verification notification.
     *
     * @return void
     */
    public function sendEmailVerificationNotification()
    {
        $this->notify(new VerifyEmailNotification);
    }

    public function digitalStore()
    {
        return $this->hasOne(\App\Models\DigitalMarketplace\DigitalStore::class);
    }

}


