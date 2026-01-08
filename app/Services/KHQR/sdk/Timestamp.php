<?php

namespace App\Services\KHQR\sdk;

use App\Services\KHQR\sdk\EMV;

class TimeStamp
{
    private string $language_preference;
    private string $timestamp_tag;

    public function __construct()
    {
        $emv = new EMV();

        $this->language_preference = $emv->language_perference;
        $this->timestamp_tag       = $emv->timestamp_tag;
    }

    /**
     * Generate timestamp tag structure
     *
     * Format:
     * 99 + LL + (00 + LL + timestampMillis)
     */
    public function value(): string
    {
        // Timestamp in milliseconds (same as JS Date.now() and Python *1000)
        $timestamp = (string) round(microtime(true) * 1000);

        // Length of timestamp (2 digits)
        $lengthOfTimestamp = str_pad(strlen($timestamp), 2, "0", STR_PAD_LEFT);

        // Inner block: language + length + timestamp
        $inner = $this->language_preference . $lengthOfTimestamp . $timestamp;

        // Length of inner block (2 digits)
        $lengthInner = str_pad(strlen($inner), 2, "0", STR_PAD_LEFT);

        // Final result
        return $this->timestamp_tag . $lengthInner . $inner;
    }
}
