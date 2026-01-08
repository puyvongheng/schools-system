<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class UserDocument extends Model
{
    use HasFactory;

    protected $table = 'user_documents';

    protected $fillable = [
        'user_information_id',
        'document_type',
        'file_path',
        'file_name',
        'notes',
    ];

    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * ✅ Relationship: ជាប់ទៅតារាង user_information
     */
    public function userInformation()
    {
        return $this->belongsTo(UserInformation::class, 'user_information_id');
    }

    /**
     * ✅ Accessor: បង្កើត URL សម្រាប់បង្ហាញឯកសារ
     */
    public function getFileUrlAttribute()
    {
        return $this->file_path ? asset('storage/' . $this->file_path) : null;
    }

    /**
     * ✅ Accessor: បង្ហាញឈ្មោះប្រភេទឯកសារជាភាសាខ្មែរ
     */
    public function getDocumentTypeKhAttribute()
    {
        $types = [
            'id_card' => 'អត្តសញ្ញាណប័ណ្ណ',
            'passport' => 'លិខិតឆ្លងដែន',
            'family_book' => 'សៀវភៅគ្រួសារ',
            'birth_certificate' => 'លិខិតកំណើត',
            'diploma' => 'សញ្ញាបត្រ',
            'transcript' => 'តារាងពិន្ទុ',
            'photo' => 'រូបថត',
            'other' => 'ឯកសារផ្សេងៗ'
        ];

        return $types[$this->document_type] ?? 'មិនស្គាល់ប្រភេទ';
    }

    /**
     * ✅ Method: upload ឯកសារ និងរក្សាទុក
     */
    public static function uploadDocument($userInfoId, $file, $type = 'other', $notes = null)
    {
        $path = $file->store('documents', 'public');

        return self::create([
            'user_information_id' => $userInfoId,
            'document_type' => $type,
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'notes' => $notes,
        ]);
    }

    /**
     * ✅ Method: លុបឯកសារពី Storage និង Database
     */
    public function deleteDocument()
    {
        if ($this->file_path && Storage::disk('public')->exists($this->file_path)) {
            Storage::disk('public')->delete($this->file_path);
        }
        return $this->delete();
    }
}
