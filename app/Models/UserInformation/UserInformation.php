<?php

namespace App\Models\UserInformation;

use App\Models\Educational\Student\Student;
use App\Models\Educational\Teacher\Teacher;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

enum Gender: string
{
    case Male = 'male';
    case Female = 'female';
}

class UserInformation extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'user_information';

    protected $fillable = [
        'first_name',
        'last_name',
        'latin_first_name',
        'latin_last_name',
        'profession',
        'gender',
        'dob',
        'avatar',
        'birth_address_id',
        'current_address_id',
        'user_id',
        'phone',
        'mom_user_information_id',
        'dad_user_information_id',
    ];

    protected $casts = [
        'first_name' => 'string',
        'last_name' => 'string',
        'latin_first_name' => 'string',
        'latin_last_name' => 'string',
        'profession' => 'string',
        'gender' => Gender::class,
        'dob' => 'date:Y-m-d',
        'avatar' => 'string',
        'birth_address_id' => 'integer',
        'current_address_id' => 'integer',
        'user_id' => 'integer',
        'phone' => 'string',
        'mom_user_information_id' => 'integer',
        'dad_user_information_id' => 'integer',
        'created_at' => 'datetime:Y-m-d-H-i',
        'updated_at' => 'datetime:Y-m-d-H-i',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        // Determine log name based on relationship
        $logName = 'user_information';

        if ($this->teacher()->exists()) {
            $logName = 'teacher';
        } elseif ($this->student()->exists()) {
            $logName = 'student';
        }

        return LogOptions::defaults()
            ->logOnly([
                'first_name',
                'last_name',
                'latin_first_name',
                'latin_last_name',
                'gender',
                'dob',
                'phone',
                'profession',

                'birth_address_id',
                'current_address_id',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName($logName)
            ->setDescriptionForEvent(function (string $eventName) use ($logName) {
                $codeName = $this->full_name;
                if ($logName === 'teacher' && $this->teacher) {
                    $codeName = "{$this->teacher->code} - {$this->full_name}";
                } elseif ($logName === 'student' && $this->student) {
                    $codeName = "{$this->student->code} - {$this->full_name}";
                }

                $key = "{$logName}_{$eventName}";

                return "{$key}|{\"name\":\"{$codeName}\"}";
            });

    }

    protected static function booted()
    {
        static::deleted(function ($userInfo) {
            if ($userInfo->birthAddress) {
                $addressId = $userInfo->birth_address_id;
                $isUsed = self::where('id', '!=', $userInfo->id)
                    ->where(function ($q) use ($addressId) {
                        $q->where('birth_address_id', $addressId)
                            ->orWhere('current_address_id', $addressId);
                    })
                    ->exists();
                if (!$isUsed) {
                    $userInfo->birthAddress->delete();
                }
            }

            if ($userInfo->currentAddress) {
                $addressId = $userInfo->current_address_id;
                $isUsed = self::where('id', '!=', $userInfo->id)
                    ->where(function ($q) use ($addressId) {
                        $q->where('birth_address_id', $addressId)
                            ->orWhere('current_address_id', $addressId);
                    })
                    ->exists();
                if (!$isUsed) {
                    $userInfo->currentAddress->delete();
                }
            }
        });
    }

    protected $appends = ['full_name', 'full_latin_name', 'full_name_kh'];

    public function getFullLatinNameAttribute()
    {
        return strtoupper("{$this->latin_first_name} {$this->latin_last_name}");
    }


    public function getFullNameAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function getFullNameKhAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function mom()
    {
        return $this->belongsTo(UserInformation::class, 'mom_user_information_id');
    }

    public function dad()
    {
        return $this->belongsTo(UserInformation::class, 'dad_user_information_id');
    }

    public function birthAddress()
    {
        return $this->belongsTo(Address::class, 'birth_address_id');
    }

    public function currentAddress()
    {
        return $this->belongsTo(Address::class, 'current_address_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function student()
    {
        return $this->hasOne(Student::class, 'user_information_id');
    }

    public function teacher()
    {
        return $this->hasOne(Teacher::class, 'user_information_id');
    }

    public static function createForUser(?int $userId, array $data)
    {
        // Prepare initial data
        $updateData = $data;
        if (!empty($userId)) {
            $updateData['user_id'] = $userId;
        }

        // Handle avatar upload/copy if provided
        if (!empty($data['avatar'])) {
            if ($data['avatar'] instanceof UploadedFile) {
                $updateData['avatar'] = $data['avatar']->store('avatars', 'public');
            } elseif (is_string($data['avatar'])) {
                $oldPath = $data['avatar'];
                $newPath = 'avatars/' . basename($oldPath);
                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->copy($oldPath, $newPath);
                    $updateData['avatar'] = $newPath;
                }
            }
        }

        // Use updateOrCreate if userId is provided to enforce 1-to-1, otherwise create new
        if (!empty($userId)) {
            $userInfo = self::updateOrCreate(['user_id' => $userId], $updateData);
        } else {
            $userInfo = self::create($updateData);
        }

        // Handle address fields
        foreach (['birth', 'current'] as $type) {
            $field = $type . '_address';
            if (!array_key_exists($field, $data) || empty(trim($data[$field] ?? ''))) {
                continue;
            }

            $value = trim($data[$field]);
            $addressData = [
                'name' => $value,
                'address_line1' => $value,
                'province' => $data[$type . '_province'] ?? null,
                'district' => $data[$type . '_district'] ?? null,
                'commune' => $data[$type . '_commune'] ?? null,
                'village' => $data[$type . '_village'] ?? null,
            ];

            if ($userInfo->{$field . '_id'}) {
                $userInfo->{$type . 'Address'}()->update($addressData);
            } else {
                $address = Address::create($addressData);
                $userInfo->{$field . '_id'} = $address->id;
            }
        }

        $userInfo->save();

        return $userInfo;
    }

    public function updateForUser(array $data)
    {
        // --- 🛠 Handle avatar Safely ---
        if (isset($data['avatar'])) {
            if ($data['avatar'] instanceof UploadedFile) {
                // Delete old avatar if exists
                if ($this->avatar && Storage::disk('public')->exists($this->avatar)) {
                    Storage::disk('public')->delete($this->avatar);
                }
                $data['avatar'] = $data['avatar']->store('avatars', 'public');
            } elseif (is_string($data['avatar']) && !empty($data['avatar'])) {
                // Handle copying from path (e.g. from Applicant)
                $oldPath = $data['avatar'];
                $newPath = 'avatars/' . basename($oldPath);
                if (Storage::disk('public')->exists($oldPath) && $oldPath !== $newPath) {
                    Storage::disk('public')->copy($oldPath, $newPath);
                    $data['avatar'] = $newPath;
                }
            }
        } else {
            // If key is missing, don't update avatar field
            unset($data['avatar']);
        }

        // ✅ Handle address fields dynamically
        foreach (['birth', 'current'] as $type) {
            $field = $type . '_address';
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $value = $data[$field];
            $addressData = [
                'name' => trim($value),
                'address_line1' => trim($value),
                'province' => $data[$type . '_province'] ?? null,
                'district' => $data[$type . '_district'] ?? null,
                'commune' => $data[$type . '_commune'] ?? null,
                'village' => $data[$type . '_village'] ?? null,
            ];

            if ($this->{$field . '_id'}) {
                $this->{$type . 'Address'}->update($addressData);
            } elseif (is_string($value) && !empty(trim($value))) {
                $address = Address::create($addressData);
                $this->{$field . '_id'} = $address->id;
            }
        }

        $this->fill($data);
        $this->save();

        return $this;
    }
}
