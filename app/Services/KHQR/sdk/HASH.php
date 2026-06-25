<?php

namespace App\Services\KHQR\sdk;

class HASH
{
    public function __construct()
    {
        // No initialization needed
    }

    /**
     * Create MD5 hash (same output as CryptoJS.MD5)
     */
    public function md5(string $data): string
    {
        if (! is_string($data)) {
            throw new \InvalidArgumentException('Data must be a string.');
        }

        // Same output format: lowercase hex, no separators
        return hash('md5', $data);
    }
}
