<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile; // បន្ថែម Class នេះ
class UserInformation extends Model
{
    use HasFactory;

    protected $table = 'user_information';

    protected $fillable = [
        'first_name',
        'last_name',
        'latin_first_name',
        'latin_last_name',
        'gender',
        'dob',
        'avatar',
        'cover',
        'contact_id',
        'birth_address_id',
        'current_address_id',
        'user_id',
        'phone'

    ];
    protected $casts = [
        'created_at' => 'datetime:Y-m-d-H-i',
        'updated_at' => 'datetime:Y-m-d-H-i',
    ];


    protected $appends = ['full_name'];
    public function getFullNameAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }


    public function contact()
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    public function birthAddress()
    {
        return $this->belongsTo(Address::class, 'birth_address_id');
    }

    public function currentAddress()
    {
        return $this->belongsTo(Address::class, 'current_address_id');
    }

    public function studentParents()
    {
        return $this->hasMany(StudentParent::class, 'user_information_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function student()
    {
        return $this->hasOne(\App\Models\Educational\Student::class, 'user_information_id');
    }

    public function teacher()
    {
        return $this->hasOne(\App\Models\Educational\Teacher::class, 'user_information_id');
    }

    public static function createForUser(?int $userId, array $data)
    {
        // user_id optional → only set if not null
        if (!empty($userId)) {
            $data['user_id'] = $userId;
        }

        // Handle avatar
        // if (!empty($data['avatar'])) {
        //     $data['avatar'] = $data['avatar']->store('avatars', 'public');
        // }

        // --- 🛠 Handle avatar (Support both Upload & Copy Path) ---
        if (!empty($data['avatar'])) {
            if ($data['avatar'] instanceof UploadedFile) {
                // ករណី Upload ថ្មីពី Form
                $data['avatar'] = $data['avatar']->store('avatars', 'public');
            } elseif (is_string($data['avatar'])) {
                // ករណីបោះ Path មកពី Applicant (Copy file)
                $oldPath = $data['avatar'];
                $newPath = 'avatars/' . basename($oldPath);

                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->copy($oldPath, $newPath);
                    $data['avatar'] = $newPath;
                }
            }
        }


        // Handle cover
        if (!empty($data['cover'])) {
            $data['cover'] = $data['cover']->store('covers', 'public');
        }

        // Create user_info row
        $userInfo = self::create($data);

        // Handle birth & current addresses
        foreach (['birth_address', 'current_address'] as $field) {

            if (!array_key_exists($field, $data)) continue;

            $value = $data[$field];

            if (is_string($value) && trim($value) !== '') {
                $address = Address::create([
                    'name'          => trim($value),
                    'address_line1' => trim($value),
                    'country'       => 'Cambodia',
                ]);

                $userInfo->{$field . '_id'} = $address->id;
            }
        }

        $userInfo->save();

        return $userInfo;
    }



    public function updateForUser(array $data)
    {
        // Handle avatar upload / replace / remove
        if (array_key_exists('avatar', $data)) {
            if ($data['avatar']) {
                // Delete old avatar
                if ($this->avatar && Storage::disk('public')->exists($this->avatar)) {
                    Storage::disk('public')->delete($this->avatar);
                }
                $data['avatar'] = $data['avatar']->store('avatars', 'public');
            } else {
                if ($this->avatar && Storage::disk('public')->exists($this->avatar)) {
                    Storage::disk('public')->delete($this->avatar);
                }
                $data['avatar'] = null;
            }
        }

        // --- 🛠 Handle avatar (Support both Upload & Copy Path) ---
        if (!empty($data['avatar'])) {
            if ($data['avatar'] instanceof UploadedFile) {
                // ករណី Upload ថ្មីពី Form
                $data['avatar'] = $data['avatar']->store('avatars', 'public');
            } elseif (is_string($data['avatar'])) {
                // ករណីបោះ Path មកពី Applicant (Copy file)
                $oldPath = $data['avatar'];
                $newPath = 'avatars/' . basename($oldPath);

                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->copy($oldPath, $newPath);
                    $data['avatar'] = $newPath;
                }
            }
        }
        

        if (array_key_exists('cover', $data)) {
            if ($data['cover']) {
                if ($this->cover && Storage::disk('public')->exists($this->cover)) {
                    Storage::disk('public')->delete($this->cover);
                }
                $data['cover'] = $data['cover']->store('covers', 'public');
            } else {
                if ($this->cover && Storage::disk('public')->exists($this->cover)) {
                    Storage::disk('public')->delete($this->cover);
                }
                $data['cover'] = null;
            }
        }



        // ✅ Handle address fields dynamically
        foreach (['birth_address', 'current_address'] as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $value = $data[$field];

            if (is_numeric($value)) {
                // Existing address ID
                $this->{$field . '_id'} = (int) $value;
            } elseif (is_string($value) && !empty(trim($value))) {
                // Create a new address record from string input
                $address = Address::create([
                    'name' => trim($value),
                    'address_line1' => trim($value),
                    'country' => 'Cambodia', // optional default
                    'is_default' => false,
                ]);
                $this->{$field . '_id'} = $address->id;
            } elseif (is_null($value)) {
                // Clear existing address link
                $this->{$field . '_id'} = null;
            }
        }

        

        $this->fill($data);
        $this->save();
        return $this;
    }
}
