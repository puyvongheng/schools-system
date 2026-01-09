<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;

class FileHelper
{
    public static function copyToStudent(?string $path, string $folder): ?string
    {
        if (!$path || !Storage::disk('public')->exists($path)) {
            return null;
        }

        $newPath = $folder . '/' . basename($path);

        Storage::disk('public')->copy($path, $newPath);

        return $newPath;
    }
}
